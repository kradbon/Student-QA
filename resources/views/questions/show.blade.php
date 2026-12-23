@extends('layouts.app')
@section('title', $question->title)
@section('content')
@inject('markup', 'App\Services\PostMarkup')
<div class="mx-auto max-w-4xl">
    <a class="mb-5 inline-flex text-sm font-medium text-slate-600 hover:text-slate-950" href="{{ route('questions.index') }}">{{ __('messages.questions') }}</a>
    <button type="button" class="study-link float-right" data-reading aria-pressed="false" hidden>{{ __('study.study_mode') }}</button>
    @if($question->status !== 'published')<div class="mb-4 rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-950" role="status">{{ __('messages.question_status') }}: <strong>{{ __('messages.status_'.$question->status) }}</strong></div>@endif
    <article class="surface p-5 sm:p-8">
        <div class="post-layout"><aside class="post-layout__vote"><x-vote-controls :target="$question" :action="route('questions.vote', $question)" :can-vote="auth()->check() && auth()->user()->can('vote', $question)" /></aside><div class="post-layout__content min-w-0">
        <div class="flex flex-wrap items-center gap-3 text-sm text-slate-600"><a class="rounded-md bg-orange-50 px-2.5 py-1 text-orange-900" href="{{ route('questions.index', ['category' => $question->category_id]) }}">{{ $question->category->name }}</a><x-user-identity :user="$question->author" compact /><time datetime="{{ $question->created_at->toIso8601String() }}">{{ $question->created_at->diffForHumans() }}</time><span>{{ $question->views }} {{ __('messages.views') }}</span></div>
        <div class="study-topics mt-3">
            @if($question->category->is_active && in_array($question->status, ['published', 'closed'], true))<a href="{{ route('atlas', ['topic'=>$question->category_id]) }}">{{ __('topics.atlas') }}</a>@endif
            @foreach($question->topics->where('is_active', true) as $topic)<a href="{{ route('atlas', ['topic'=>$topic->id]) }}">{{ $topic->name }}</a>@endforeach
        </div>
        <h1 class="mt-4 text-2xl font-semibold leading-tight tracking-tight text-slate-950 sm:text-3xl">{{ $question->title }}</h1>
        <div class="post-text mt-5">@if($question->uses_markdown){{ $markup->render($question->body) }}@else<div class="whitespace-pre-line">{{ $question->body }}</div>@endif</div>
        @if($question->attachments->isNotEmpty())<div class="mt-5 border-t border-slate-200 pt-4"><h2 class="text-sm font-semibold text-slate-900">{{ __('messages.attachments') }}</h2><div class="mt-2 flex flex-wrap gap-3">@foreach($question->attachments as $file)<a class="text-sm font-medium text-orange-800 hover:underline" href="{{ route('attachments.question', $file) }}">{{ $file->original_name }}</a>@endforeach</div></div>@endif
        <div class="mt-6 flex flex-wrap items-center gap-3 border-t border-slate-200 pt-4">
            <x-save-post :question="$question" :saved="$saved"/>
            @can('history', $question)<a class="study-link" href="{{ route('questions.revisions', $question) }}">{{ __('revisions.title') }}</a>@endcan
            @can('update', $question)<a class="text-sm font-semibold text-orange-800 hover:underline" href="{{ route('questions.edit', $question) }}">{{ __('messages.edit') }}</a>@endcan
            @can('close', $question)<form method="post" action="{{ route('questions.close', $question) }}">@csrf @method('PATCH')<button class="text-sm font-medium text-slate-600 hover:text-slate-950">{{ __('messages.close_question') }}</button></form>@endcan
            @can('delete', $question)<form method="post" action="{{ route('questions.destroy', $question) }}" data-confirm="{{ __('messages.confirm_delete') }}">@csrf @method('DELETE')<button class="text-sm font-medium text-orange-700 hover:text-orange-900">{{ __('messages.delete') }}</button></form>@endcan
            @auth @if(auth()->user()->isRole('student') && $question->status === 'published' && $question->user_id !== auth()->id())<form method="post" action="{{ route('reports.store') }}" class="ml-auto">@csrf<input type="hidden" name="type" value="question"><input type="hidden" name="id" value="{{ $question->id }}"><input type="hidden" name="reason" value="inappropriate"><button class="text-sm text-slate-500 hover:text-orange-700">{{ __('messages.report') }}</button></form>@endif @endauth
        </div>
        </div></div>
    </article>

    <section class="mt-9" aria-labelledby="answers-heading"><div class="mb-4 flex flex-wrap items-center justify-between gap-3"><h2 id="answers-heading" class="text-xl font-semibold text-slate-950">{{ __('messages.answers') }} <span class="text-slate-500">({{ $answers->total() }})</span></h2>
            <nav class="study-tabs" aria-label="{{ __('topics.sort_answers') }}">
                <a href="{{ route('questions.show', $question) }}#answers-heading" @unless($newest) aria-current="page" @endunless>{{ __('messages.sort_popular') }}</a>
                <a href="{{ route('questions.show', [$question, 'answers'=>'latest']) }}#answers-heading" @if($newest) aria-current="page" @endif>{{ __('messages.sort_latest') }}</a>
            </nav></div>
        <div class="space-y-3">
        @forelse($question->answers as $answer)
            <article id="answer-{{ $answer->id }}" class="surface p-5 sm:p-6 {{ $question->accepted_answer_id === $answer->id ? 'answer-accepted' : '' }}">
                <div class="post-layout"><aside class="post-layout__vote"><x-vote-controls :target="$answer" :action="route('answers.vote', $answer)" :can-vote="auth()->check() && auth()->user()->can('vote', $answer)" />@if($question->accepted_answer_id === $answer->id)<span class="accepted-mark" aria-hidden="true"><x-nav-icon name="check"/></span>@endif</aside><div class="post-layout__content min-w-0">
                @if($question->accepted_answer_id === $answer->id)<p class="study-solved mb-4"><x-nav-icon name="check"/>{{ __('messages.accepted_answer') }} · {{ __('study.chosen') }}</p>@endif
                <div class="post-text">@if($answer->uses_markdown){{ $markup->render($answer->body) }}@else<div class="whitespace-pre-line">{{ $answer->body }}</div>@endif</div>
                @if($answer->attachments->isNotEmpty())<div class="mt-3 flex flex-wrap gap-3">@foreach($answer->attachments as $file)<a class="text-sm font-medium text-orange-800 hover:underline" href="{{ route('attachments.answer', $file) }}">{{ $file->original_name }}</a>@endforeach</div>@endif
                <div class="mt-5 flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-slate-200 pt-4 text-sm text-slate-600"><x-user-identity :user="$answer->author" compact /><time datetime="{{ $answer->created_at->toIso8601String() }}">{{ $answer->created_at->diffForHumans() }}</time>
                    <a class="study-link" href="{{ $answer->permalink() }}" data-permalink><x-nav-icon name="link"/>#{{ $answer->id }}</a>
                    <x-save-post :question="$question" :answer="$answer" :saved="$saved"/>
                    @can('accept', $answer) @if($question->accepted_answer_id !== $answer->id)<form method="post" action="{{ route('answers.accept', $answer) }}">@csrf<button class="text-sm font-semibold text-orange-800 hover:underline">{{ __('messages.accept_answer') }}</button></form>@else<form method="post" action="{{ route('answers.unaccept', $answer) }}">@csrf @method('DELETE')<button class="study-link">{{ __('study.unaccept') }}</button></form>@endif @endcan
                    @can('history', $answer)<a class="study-link" href="{{ route('answers.revisions', $answer) }}">{{ __('revisions.title') }}</a>@endcan
                    @can('update', $answer)<details class="basis-full"><summary class="cursor-pointer font-semibold text-orange-800">{{ __('messages.edit_answer') }}</summary><form method="post" action="{{ route('answers.update', $answer) }}" class="mt-3">@csrf @method('PUT')<input type="hidden" name="revision" value="{{ $answer->revisionToken() }}"><label class="block text-sm font-semibold text-slate-800">{{ __('messages.your_answer') }}<textarea name="body" rows="4" required class="mt-1.5 w-full rounded-lg border px-3 py-2.5 text-sm">{{ $answer->body }}</textarea></label><button class="btn-primary mt-2 min-h-9 px-3 py-1 text-sm">{{ __('messages.save_changes') }}</button></form></details>@endcan
                    @can('delete', $answer)<form method="post" action="{{ route('answers.destroy', $answer) }}" data-confirm="{{ __('messages.confirm_delete') }}">@csrf @method('DELETE')<button class="text-sm font-medium text-orange-700 hover:underline">{{ __('messages.delete') }}</button></form>@endcan
                    @auth @if(auth()->user()->isRole('student') && $question->status === 'published' && $answer->user_id !== auth()->id())<form method="post" action="{{ route('reports.store') }}">@csrf<input type="hidden" name="type" value="answer"><input type="hidden" name="id" value="{{ $answer->id }}"><input type="hidden" name="reason" value="inappropriate"><button class="text-sm text-slate-500 hover:text-orange-700">{{ __('messages.report') }}</button></form>@endif @endauth
                </div>
                </div></div>
            </article>
        @empty<div class="surface p-8 text-center"><p class="font-medium text-slate-900">{{ __('messages.no_answers') }}</p><p class="mt-1 text-sm text-slate-600">{{ __('messages.be_first_answer') }}</p></div>@endforelse
        </div>
        <div class="mt-4">{{ $answers->links() }}</div>
    </section>

    @auth @if(auth()->user()->isRole('student') && $question->status === 'published' && $question->user_id !== auth()->id())
        <form method="post" enctype="multipart/form-data" action="{{ route('answers.store', $question) }}" class="surface mt-7 p-5 sm:p-6">@csrf<h2 class="text-lg font-semibold text-slate-950">{{ __('messages.your_answer') }}</h2><x-editor :label="__('messages.answer_prompt')" :draft-key="'answer-'.$question->id" :minimum="10" /><label class="mt-4 block text-sm font-semibold text-slate-800">{{ __('messages.attachments') }}<input class="mt-1.5 block w-full rounded-lg border bg-white p-2.5 text-sm" type="file" name="attachments[]" multiple @if(config('filesystems.database_uploads')) data-total-limit="{{ __('messages.attachment_total') }}" @endif accept=".jpg,.jpeg,.png,.pdf,.txt,.doc,.docx,.zip">@if(config('filesystems.database_uploads'))<span class="mt-1 block text-xs font-normal text-slate-500">{{ __('messages.attachment_total') }}</span>@endif</label><button class="btn-primary mt-5" type="submit">{{ __('messages.submit_answer') }}</button></form>
    @endif @else<p class="surface mt-7 p-4 text-sm text-slate-700"><a class="font-semibold text-orange-800 hover:underline" href="{{ route('login') }}">{{ __('messages.login') }}</a> {{ __('messages.login_to_answer') }}</p>@endauth
    @if($related->isNotEmpty())
        <section class="study-panel mt-6"><h2>{{ __('topics.related') }}</h2>
            @foreach($related as $post)<a class="study-source" href="{{ route('questions.show', $post) }}">{{ $post->title }}</a>@endforeach
        </section>
    @endif
</div>
@endsection
