<?php

use App\Models\Answer;
use App\Models\Question;
use App\Models\User;
use App\Services\PostAttachments;
use App\Services\QuestionSearch;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

require __DIR__.'/../../vendor/autoload.php';

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException($message);
    }
}

$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$mysql = config('database.connections.mysql');
$db = $mysql['database'];
check($app->environment('testing') && ! $app->configurationIsCached()
    && config('database.default') === 'mysql' && ! $mysql['url'] && ! $mysql['unix_socket']
    && $mysql['host'] === '127.0.0.1' && preg_match('/^apex_[a-f0-9]{20}$/D', $db),
    'Use the disposable MySQL launcher.');
$expected = realpath(storage_path('framework/testing')).DIRECTORY_SEPARATOR.'mysql-'.substr($db, 5).DIRECTORY_SEPARATOR.'data';
check(getenv('APEX_MYSQL_DATA') === $expected && is_dir($expected)
    && realpath(DB::scalar('SELECT @@datadir')) === $expected && DB::scalar('SELECT DATABASE()') === $db,
    'Unexpected MySQL instance.');

if (isset($argv[1])) {
    [$actor, $method, $uri, $data] = json_decode($argv[1], true, flags: JSON_THROW_ON_ERROR);
    auth()->setUser(User::findOrFail($actor));
    $request = Request::create($uri, $method, $data, server: ['HTTP_ACCEPT' => 'application/json']);
    $kernel = $app->make(HttpKernel::class);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    echo $response->getStatusCode();
    exit;
}

// Hold the contested row until both independent HTTP requests are waiting in InnoDB.
function race(string $name, $row, array $requests, array $expected): void
{
    $workers = [];
    try {
        DB::transaction(function () use ($row, $requests, &$workers): void {
            $row->newQuery()->lockForUpdate()->findOrFail($row->id);
            foreach ($requests as $request) {
                $worker = new Process([PHP_BINARY, __FILE__, json_encode($request, JSON_THROW_ON_ERROR)]);
                $worker->start();
                $workers[] = $worker;
            }
            $deadline = microtime(true) + 12;
            while (DB::scalar('SELECT COUNT(DISTINCT REQUESTING_THREAD_ID) FROM performance_schema.data_lock_waits') < count($workers)) {
                foreach ($workers as $worker) {
                    check($worker->isRunning(), 'Worker exited before contention. '.$worker->getOutput().$worker->getErrorOutput());
                }
                check(microtime(true) < $deadline, 'Timed out waiting for InnoDB row contention.');
                usleep(20000);
            }
        });
        $statuses = [];
        foreach ($workers as $worker) {
            check($worker->wait() === 0, $worker->getErrorOutput());
            $statuses[] = (int) $worker->getOutput();
        }
        sort($statuses);
        check($statuses === $expected, "$name returned ".json_encode($statuses).implode('', array_map(fn ($w) => $w->getErrorOutput(), $workers)));
        echo $name.' '.implode(', ', $statuses).PHP_EOL;
    } finally {
        foreach ($workers as $worker) {
            $worker->stop();
        }
    }
}

check(DB::select('SHOW TABLES') === [], 'The schema must be empty.');
check(Artisan::call('migrate', ['--no-interaction' => true]) === 0, Artisan::output());
$files = glob(database_path('migrations/2026_12_*.php'));
foreach (array_reverse($files) as $file) {
    (require $file)->down();
}
$question = Question::factory()->create(['title' => 'Ҷустуҷӯ дар PHP', 'body' => 'Пример строки 100%']);
$answer = Answer::factory()->create(['question_id' => $question->id]);
$question->update(['accepted_answer_id' => $answer->id]);
$answer->author->forceFill(['reputation' => 44])->save();
foreach ($files as $file) {
    (require $file)->up();
}
check($question->fresh()->acceptedAnswer->body === $answer->body && $answer->author->fresh()->reputation === 44, 'Migration changed legacy data.');
$pending = Question::factory()->create(['status' => 'pending', 'body' => $question->body]);
foreach (['ҷустуҷӯ', 'ПРИМЕР', 'Ҷу', '%', 'php'] as $term) {
    $results = app(QuestionSearch::class)->query($term)->get();
    check($results->modelKeys() === [$question->id], "Search mismatch for $term");
}
echo "Legacy migration round trip and multilingual search passed.\n";

$edit = fn ($body) => [$pending->user_id, 'PUT', "/questions/$pending->id", [
    'title' => 'How do we compare two strings?', 'category_id' => $pending->category_id,
    'body' => $body, 'revision' => $pending->revisionToken(),
]];
race('Concurrent edits', $pending, [$edit('First correction to the question.'), $edit('Second correction to the question.')], [302, 409]);
$pending->refresh();
check($pending->revision_number === 1 && DB::table('post_revisions')->count() === 1, 'Edit conflict created incorrect history.');

[$first, $second] = User::factory()->count(2)->create();
$vote = fn ($user) => [$user->id, 'POST', "/questions/$question->id/vote", ['value' => 1]];
race('Two voters', $question, [$vote($first), $vote($second)], [302, 302]);
check($question->votes()->count() === 2 && $question->author->reputation === 20, 'Lost vote or points.');
race('Same voter toggling twice', $question, [$vote($first), $vote($first)], [302, 302]);
check($question->votes()->count() === 2 && $question->author->fresh()->reputation === 20
    && DB::table('reputation_changes')->count() === 4 && DB::table('reputation_changes')->sum('delta') == 20, 'Vote history mismatch.');

[$a, $b] = User::factory()->count(2)->create(['role' => 'admin']);
$review = fn ($user, $decision) => [$user->id, 'POST', "/moderator/questions/$pending->id/$decision", ['case_version' => $pending->case_version, 'revision' => $pending->revisionToken(), 'note' => 'Reviewed']];
race('Approve versus reject', $pending, [$review($a, 'approve'), $review($b, 'reject')], [302, 409]);
check(in_array($pending->fresh()->status, ['published', 'rejected'], true) && $pending->moderationLogs()->count() === 1
    && $pending->author->notifications()->count() === 1, 'Duplicate or missing decision.');

$case = Question::factory()->create(['status' => 'pending']);
$claim = fn ($actor) => [$actor->id, 'POST', "/moderator/cases/question/$case->id", ['case_version' => 0, 'action' => 'claim']];
race('Concurrent case claims', $case, [$claim($a), $claim($b)], [302, 409]);
check($case->fresh()->case_version === 1 && $case->moderationLogs()->count() === 1, 'Duplicate claim');

$demote = fn ($actor, $target) => [$actor->id, 'PATCH', "/admin/users/$target->id", ['role' => 'student', 'status' => 'active']];
race('Mutual administrator demotion', $a, [$demote($a, $b), $demote($b, $a)], [302, 403]);
check(User::where('role', 'admin')->where('status', 'active')->count() === 1
    && DB::table('moderation_logs')->where('action', 'admin_account_update')->count() === 1, 'Last administrator invariant failed.');
$admin = User::where('role', 'admin')->sole();
foreach (['/admin', '/leaderboard?period=week', "/questions/$question->id?answer=$answer->id", '/moderator/queue'] as $url) {
    $worker = new Process([PHP_BINARY, __FILE__, json_encode([$admin->id, 'GET', $url, []], JSON_THROW_ON_ERROR)]);
    $worker->mustRun();
    check(trim($worker->getOutput()) === '200', $url.' '.$worker->getErrorOutput());
}
$rows = [];
for ($i = 0; $i < 500; $i++) {
    $rows[] = ['user_id' => $first->id, 'category_id' => $question->category_id, 'status' => 'published', 'title' => "Search fixture $i", 'body' => 'Алгоритм ҷустуҷӯ PHP'];
}
DB::table('questions')->insert($rows);
foreach (['PHP', 'ҷу'] as $term) {
    $search = app(QuestionSearch::class)->query($term)->limit(12);
    $plan = DB::select('EXPLAIN '.$search->toSql(), $search->getBindings());
    $start = hrtime(true);
    for ($run = 0; $run < 5; $run++) {
        check($search->get()->count() === 12, 'Search failed');
    }
    echo $term.' mean '.round((hrtime(true) - $start) / 5000000, 2).' ms, access '.implode(',', array_column($plan, 'type')).PHP_EOL;
}
check(config('filesystems.database_uploads'), 'Database uploads disabled.');
$bytes = str_repeat('0123456789abcdef', 262144);
$request = Request::create('/questions', 'POST', files: [
    'attachments' => [UploadedFile::fake()->createWithContent('sample.txt', $bytes)],
]);
$request->setUserResolver(fn () => $question->author);
DB::transaction(fn () => PostAttachments::store($request, $question));
DB::disconnect();
check(base64_decode(DB::table('upload_contents')->where('question_attachment_id', $question->attachments()->sole()->id)->value('base64')) === $bytes,
    'Database upload did not survive reconnect.');
echo "4 MiB database attachment survived reconnect.\n";

echo "Scenarios passed.\n";
