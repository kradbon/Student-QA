<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReadinessController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::table('users')->select('email_challenge')->limit(1)->get();
            DB::table('questions')->select('case_version', 'revision_number')->limit(1)->get();
            $ready = $this->writableDirectory(storage_path('framework/views'));
            if (config('filesystems.database_uploads')) {
                DB::table('upload_contents')->select('user_id', 'question_attachment_id', 'answer_attachment_id', 'base64')->limit(0)->get();
            } else {
                $ready = $ready && $this->writableDirectory(config('filesystems.disks.local.root'));
            }
            if (config('session.driver') === 'database') {
                DB::connection(config('session.connection'))->table(config('session.table'))->select('id')->limit(0)->get();
            }
            if (config('cache.default') === 'database') {
                DB::connection(config('cache.stores.database.connection'))->table(config('cache.stores.database.table'))->select('key')->limit(0)->get();
            }
            if ($ready && app()->environment('production')) {
                // Resolve the same key and cipher used for session cookies.
                app('encrypter');
                $ready = $this->assetsReady();
            }
        } catch (Throwable $error) {
            report($error);
            $ready = false;
        }
        $release = (string) config('app.release');

        return response()->json(['ready' => $ready, 'revision' => preg_match('/^[0-9a-f]{40}$/D', $release) ? substr($release, 0, 12) : null],
            $ready ? 200 : 503, ['Cache-Control' => 'no-store']);
    }

    private function writableDirectory(string $path): bool
    {
        return is_dir($path) && is_writable($path);
    }

    private function assetsReady(): bool
    {
        $manifest = public_path('build/manifest.json');
        if (is_file(public_path('hot')) || ! is_readable($manifest)) {
            return false;
        }

        $entries = json_decode(file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR);
        foreach (['resources/css/app.css', 'resources/js/app.js'] as $entry) {
            $file = $entries[$entry]['file'] ?? null;
            if (! is_string($file) || ! is_file(public_path('build/'.$file)) || ! is_readable(public_path('build/'.$file))) {
                return false;
            }
        }

        return true;
    }
}
