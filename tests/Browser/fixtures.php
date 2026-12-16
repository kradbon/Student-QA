<?php

use App\Models\Answer;
use App\Models\Category;
use App\Models\LearningPath;
use App\Models\Question;
use App\Models\User;
use App\Services\PostRevisions;
use App\Services\ReputationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = realpath(DB::connection()->getDatabaseName());
$root = realpath(storage_path('framework/testing')).DIRECTORY_SEPARATOR;
if (! $app->environment('local') || DB::getDriverName() !== 'sqlite' || ! $database
    || ! str_starts_with($database, $root.'review-') || basename($database) !== 'review.sqlite') {
    throw new LogicException('Only the browser fixture database is supported.');
}
$source = Question::sole();
$peer = Answer::sole()->author;
$leader = User::factory()->create(['name' => 'Zarina Karimova', 'email' => 'zarina@example.com', 'reputation' => 1000]);
$points = app(ReputationService::class);
$points->setEvent($leader, 'leader-week', 'vote', 250);
$points->setEvent($peer, 'peer-week', 'vote', 125);
$points->setEvent($source->author, 'student-week', 'vote', 75);
$topics = Category::orderBy('id')->pluck('id');
$source->topics()->attach([$topics[1], $topics[2]]);
$questions = [
    ['How does a binary search narrow the range?', 'I understand that we compare the middle value. Why can we discard half the array?', 'In a sorted array all elements on that side are also outside the target range.'],
    ['Почему сортировка меняет порядок одинаковых элементов?', 'Разбираю разницу между устойчивой и неустойчивой сортировкой.', 'Устойчивая сортировка сохраняет исходный порядок равных элементов.'],
];
$path = LearningPath::create(['name' => 'Searching and sorting', 'length' => 2]);
foreach ($questions as $index => [$title, $body, $solution]) {
    $question = Question::create(['user_id' => $source->user_id, 'category_id' => $topics[0], 'status' => 'published', 'title' => $title, 'body' => $body]);
    $question->topics()->attach([$topics[$index + 1], $topics[3]]);
    $answer = $question->answers()->create(['user_id' => $peer->id, 'body' => $solution]);
    $question->update(['accepted_answer_id' => $answer->id]);
    $path->steps()->attach($question->id, ['position' => $index + 1]);
}

$draft = Question::create(['user_id' => $source->user_id, 'category_id' => $topics[0], 'status' => 'pending',
    'title' => 'How do I sort this array?', 'body' => 'My array contains a list of student scores.']);
DB::transaction(function () use ($draft) {
    PostRevisions::edit($draft, $draft->author, function () use ($draft) {
        $draft->title = 'How can I sort scores without losing the student IDs?';
        $draft->body = 'I tried sort() in PHP. The scores are in order, but the original numeric keys have changed. How can I keep the IDs?';
        $draft->transitionTo('pending');
    });
});
