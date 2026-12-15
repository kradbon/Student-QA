<?php

namespace App\Http\Requests;

use App\Models\Question;
use App\Services\PlatformSettingsService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $question = $this->route('question');

        return $question ? $this->user()->can('update', $question) : $this->user()->can('create', Question::class);
    }

    public function rules(PlatformSettingsService $settings): array
    {
        $question = $this->route('question');
        $available = max(0, 3 - ($question?->attachments()->count() ?? 0));
        $maxKb = max(1024, min(20480, (int) $settings->get('upload_max_mb', '5') * 1024));

        return [
            'submission_key' => ['sometimes', 'uuid'],
            'revision' => [$question ? 'required' : 'prohibited', 'string', 'size:64'],
            'title' => ['bail', 'required', 'string', 'min:12', 'max:180'],
            'body' => ['bail', 'required', 'string', 'min:20', 'max:20000'],
            'content_language' => ['nullable', 'string', 'in:tj,ru,en'],
            'topics' => ['nullable', 'array', 'max:3'],
            'topics.*' => ['bail', 'integer', 'distinct', Rule::exists('categories', 'id')->where('is_active', true)],
            'category_id' => ['bail', 'required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'attachments' => ['sometimes', 'array', 'max:'.$available],
            'attachments.*' => ['file', 'mimes:jpg,jpeg,png,pdf,txt,doc,docx,zip', 'extensions:jpg,jpeg,png,pdf,txt,doc,docx,zip', 'max:'.$maxKb],
        ];
    }
}
