<?php

namespace App\Http\Controllers;

use App\Models\AnswerAttachment;
use App\Models\QuestionAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController extends Controller
{
    public function question(Request $request, QuestionAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment->question);

        return $this->download($attachment, 'question-attachments');
    }

    public function answer(Request $request, AnswerAttachment $attachment): StreamedResponse
    {
        $this->authorize('view', $attachment->answer->question);

        abort_unless($attachment->answer->status === 'published' || $request->user()->isRole('moderator', 'admin'), 403);

        return $this->download($attachment, 'answer-attachments');
    }

    private function download(QuestionAttachment|AnswerAttachment $attachment, string $folder): StreamedResponse
    {
        abort_unless(preg_match('~^'.$folder.'/[a-zA-Z0-9_-]+\.[a-zA-Z0-9]+$~D', $attachment->path), 404);
        $name = basename(str_replace('\\', '/', $attachment->original_name));
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        if ($attachment->disk === 'database') {
            $payload = DB::table('upload_contents')->where($attachment->getForeignKey(), $attachment->id)->value('base64');
            abort_if(is_null($payload), 404);

            return response()->streamDownload(function () use ($payload) {
                echo base64_decode($payload);
            }, $name, $headers + ['Content-Type' => 'application/octet-stream']);
        }

        abort_unless($attachment->disk === 'local' && Storage::disk('local')->exists($attachment->path), 404);

        return Storage::disk('local')->download($attachment->path, $name, $headers);
    }
}
