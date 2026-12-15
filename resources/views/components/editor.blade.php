@props(['label', 'draftKey', 'value' => '', 'minimum', 'question' => false])
<div class="study-editor" data-editor data-draft-key="{{ auth()->id() }}-{{ $draftKey }}" data-preview="{{ route('questions.preview') }}" data-error="{{ __('study.failure') }}">
    <input type="hidden" name="submission_key" value="{{ old('submission_key', (string) Str::uuid()) }}">
    <label for="post-body">{{ $label }}</label>
    <p>{{ $question ? __('study.checklist') : __('study.quality') }}</p>
    <div class="study-row" data-tools hidden>
        <button type="button" data-format="bold">{{ __('study.bold') }}</button>
        <button type="button" data-format="code">{{ __('study.code') }}</button>
        <button type="button" data-toggle-preview data-write="{{ __('study.write') }}" data-read="{{ __('study.preview') }}">{{ __('study.preview') }}</button>
    </div>
    <textarea id="post-body" @if($question) data-similar-body @endif name="body" rows="8" minlength="{{ $minimum }}" maxlength="20000" required>{{ old('body', $value) }}</textarea>
    <div class="post-text" data-result hidden aria-live="polite"></div>
    <div class="study-row" data-drafts hidden>
        <label><input type="checkbox" data-opt-in> {{ __('study.draft') }}</label>
        <button type="button" data-restore hidden>{{ __('study.restore') }}</button>
        <button type="button" data-discard hidden>{{ __('study.discard') }}</button>
    </div>
</div>
