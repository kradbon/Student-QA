<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class AvatarController extends Controller
{
    public function __invoke(string $filename): Response
    {
        $payload = DB::table('upload_contents')
            ->join('users', 'users.id', '=', 'upload_contents.user_id')
            ->where('users.avatar_path', 'avatars/'.$filename)
            ->value('base64');
        abort_if(is_null($payload), 404);
        $extension = pathinfo($filename, PATHINFO_EXTENSION);

        return response(base64_decode($payload), 200, [
            'Content-Type' => 'image/'.($extension === 'jpg' ? 'jpeg' : $extension),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-cache',
        ]);
    }
}
