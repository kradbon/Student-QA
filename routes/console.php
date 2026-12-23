<?php

use App\Models\Category;
use App\Models\User;
use App\Services\PostAttachments;
use Database\Seeders\ApexAccounts;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

Artisan::command('apex:preflight', function () {
    $issues = [];
    if (! app()->environment('production') || config('app.debug') || ! str_starts_with(config('app.url'), 'https://')) {
        $issues[] = 'Check production mode, debug and HTTPS URL.';
    }
    if (! config('session.secure') || ! config('session.http_only')
        || ! in_array(config('session.same_site'), ['strict', 'lax'], true)) {
        $issues[] = 'Check Secure, HttpOnly and SameSite session settings.';
    }
    $root = realpath(config('filesystems.disks.local.root'));
    $publicRoots = array_filter(array_map('realpath', [public_path(), ...array_values(config('filesystems.links', []))]));
    $exposed = array_any($publicRoots, fn ($path) => str_starts_with($root.DIRECTORY_SEPARATOR, $path.DIRECTORY_SEPARATOR));
    if (config('filesystems.database_uploads')) {
        if (! DB::getSchemaBuilder()->hasTable('upload_contents')) {
            $issues[] = 'Run the upload contents migration.';
        }
    } elseif (! $root || ! is_writable($root) || $exposed) {
        $issues[] = 'Check private attachment directory permissions and public links.';
    }
    $db = DB::connection();
    if ($db->getDriverName() === 'sqlite' && ($db->getDatabaseName() === ':memory:'
        || realpath($db->getDatabaseName()) === realpath(database_path('database.sqlite')))) {
        $issues[] = 'Provision persistent storage separate from the checkout SQLite snapshot.';
    }
    if ($db->table('users')->where('status', 'active')->whereIn(DB::raw('lower(email)'), [
        'student@example.com', 'peer@example.com', 'farid@example.com', 'moderator@example.com', 'admin@example.com',
    ])->exists()) {
        $issues[] = 'Active demo identities require review.';
    }
    foreach ($issues as $issue) {
        $this->error($issue);
    }
    $this->info('Verify ingress trust, persistent storage and backup recovery separately.');

    return $issues ? 1 : 0;
})->purpose('Read-only checks of release configuration and demo accounts after migrations');

Artisan::command('attachments:prune {--apply : Remove the matching files}', function () {
    $disk = Storage::disk('local');
    $cutoff = now()->subDay()->timestamp;
    $dryRun = ! $this->option('apply');
    $count = 0;
    foreach (['question-attachments', 'answer-attachments'] as $folder) {
        foreach ($disk->files($folder) as $path) {
            if (preg_match('~/[a-zA-Z0-9]{40}\.[a-zA-Z0-9]+$~D', $path)
                && $disk->lastModified($path) < $cutoff && PostAttachments::removeIfOrphaned($path, $dryRun)) {
                $count++;
            }
        }
    }
    $this->info(($dryRun ? 'Dry run. ' : '')."Orphaned attachments matched: $count");
})->purpose('Check private post uploads older than 24 hours for missing database records');

Artisan::command('apex:initialize', function () {
    if (! DB::table('categories')->exists()) {
        foreach (['programming' => 'Барномасозӣ', 'mathematics' => 'Математика', 'physics' => 'Физика', 'languages' => 'Забонҳо', 'other' => 'Дигар'] as $slug => $name) {
            Category::firstOrCreate(['slug' => $slug], ['name' => $name, 'is_active' => true]);
        }
    }
    app(ApexAccounts::class)->run();
    if (! DB::table('users')->where('role', 'admin')->where('status', 'active')->exists()) {
        $this->warn('No active administrator. Use apex:admin in the service console to create one.');
    }
})->purpose('Initialize subjects and optionally provision Apex demo accounts once');

Artisan::command('apex:admin', function () {
    $email = $this->ask('New administrator email');
    $password = $this->secret('New administrator password (at least 16 characters)');
    $data = validator(compact('email', 'password'), [
        'email' => ['required', 'email', 'max:190', 'unique:users,email'],
        'password' => ['required', 'string', 'min:16', 'max:72'],
    ])->validate();
    $user = User::create([...$data, 'role' => 'admin', 'status' => 'active', 'name' => 'Administrator']);
    $user->audit('admin_created');
    $this->info('Administrator created.');
})->purpose('Provision a new administrator from a trusted console');
