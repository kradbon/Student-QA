@extends('layouts.app')
@section('title', __('study.review'))
@section('content')
<div class="study-wrap study-review">
    <a href="{{ route('study.index') }}" class="study-link"><x-nav-icon name="bookmark"/>{{ __('study.library') }}</a>
    <div class="study-row"><h1>{{ __('study.review') }}</h1><span>{{ __('study.due') }} · {{ $due }}</span></div>
    @if($card)
        <article class="study-panel">
            <h2>{{ $card->prompt }}</h2>
            @if($card->hint)<details><summary>{{ __('apex.hint') }}</summary><p>{{ $card->hint }}</p></details>@endif
            <details>
                <summary>{{ __('study.reveal') }}</summary>
                <blockquote>{{ $card->solution }}</blockquote>
                <form action="{{ route('study.grade', $card) }}" method="post" class="study-row">@csrf
                    <button class="study-link" name="grade" value="again">{{ __('study.again') }}</button>
                    <button class="study-button" name="grade" value="remembered">{{ __('study.remembered', ['days' => $card->nextInterval()]) }}</button>
                </form>
            </details>
            <a class="study-link" href="{{ $card->sourceUrl() }}">{{ __('study.source') }} <x-nav-icon name="arrow"/></a>
        </article>
    @else
        <div class="study-panel"><h2>{{ __('study.caught') }}</h2><p>{{ __('study.empty') }}</p></div>
    @endif
    <p>{{ __('study.schedule') }}</p>
</div>
@endsection
