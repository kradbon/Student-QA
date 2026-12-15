@extends('layouts.app')
@section('title', __('revisions.title'))
@section('content')
<div class="mx-auto max-w-4xl space-y-5">
    <a class="study-link" href="{{ route('questions.show', $question) }}{{ $answer ? '#answer-'.$answer->id : '' }}">{{ $question->title }}</a>
    <h1 class="text-2xl font-semibold">{{ __('revisions.title') }} @if($answer) · {{ __('messages.answers') }} #{{ $answer->id }} @endif</h1>
    @forelse($revisions as $revision)
        <article class="surface space-y-4 p-5">
            <h2 class="font-semibold">{{ $revision->name ?? '—' }} · {{ $revision->created_at }} UTC</h2>
            @foreach(json_decode($revision->changes, true, flags: JSON_THROW_ON_ERROR) as $field => $pair)
                <section>
                    <h3 class="mb-2 font-medium">{{ __('revisions.fields.'.$field) }}</h3>
                    <div class="grid gap-3 md:grid-cols-2">
                        @foreach($pair as $index => $value)
                            <div class="min-w-0 rounded-lg border p-3">
                                <h4 class="eyebrow">{{ __('revisions.'.($index ? 'after' : 'before')) }}</h4>
                                <p class="post-text mt-2 whitespace-pre-wrap">{{ $field === 'format' ? __('revisions.'.$value) : (filled($value) ? $value : '—') }}</p>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </article>
    @empty
        <p class="surface p-5">{{ __('revisions.empty') }}</p>
    @endforelse
    {{ $revisions->links() }}
</div>
@endsection
