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
            DB::table('questions')->select('case_version','revision_number')->limit(1)->get();
            $ready=is_writable(config('filesystems.disks.local.root')) && is_writable(storage_path('framework/views'))
                && (!app()->environment('production') || (is_file(public_path('build/manifest.json')) && filled(config('app.key'))));
        } catch (Throwable $error) {
            report($error);
            $ready=false;
        }
        $release=(string)config('app.release');

        return response()->json(['ready'=>$ready,'revision'=>preg_match('/^[0-9a-f]{40}$/D',$release)?substr($release,0,12):null],
            $ready?200:503,['Cache-Control'=>'no-store']);
    }
}
