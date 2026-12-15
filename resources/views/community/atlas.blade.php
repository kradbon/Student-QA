@extends('layouts.app')
@section('title', __('topics.atlas'))
@section('content')
<div class="study-wrap">
    <div class="study-row"><h1>{{ __('topics.atlas') }}</h1><a class="study-link" href="{{ route('paths.index') }}">{{ __('paths.title') }}</a></div>
    @if($focus)
        <form action="{{ route('atlas') }}" class="study-search">
            <select name="topic" aria-label="{{ __('messages.category') }}">
                @foreach($topics as $topic)<option value="{{ $topic->id }}" @selected($topic->is($focus))>{{ $topic->name }}</option>@endforeach
            </select>
            <button class="study-button">{{ __('messages.open') }}</button>
        </form>
        <div class="study-row">
            <h2><a href="{{ route('questions.index', ['category'=>$focus->id]) }}">{{ $focus->name }}</a></h2>
            @if(auth()->user()?->isRole('student'))
                <form method="post" action="{{ route('topics.follow', $focus) }}">@csrf @method($following ? 'DELETE' : 'PUT')
                    <button class="study-link">{{ __($following ? 'topics.unfollow' : 'topics.follow') }}</button>
                </form>
            @endif
        </div>
        <dl class="study-stats">@foreach($counts as $label=>$count)<div><dt>{{ __($label) }}</dt><dd>{{ $count }}</dd></div>@endforeach</dl>
        <section class="study-panel">
            <h2>{{ __('topics.connections') }}</h2>
            <p>{{ __('topics.observed') }}</p>
            @if($links->isNotEmpty())
                <div class="grid items-center gap-5 md:grid-cols-2">
                    <svg class="atlas-map" viewBox="0 0 300 250" aria-hidden="true" focusable="false">
                        @foreach($links as $index=>$link)
                            @php($angle = 2 * M_PI * $index / $links->count() - M_PI / 2)
                            @php($x = round(150 + cos($angle)*108))
                            @php($y = round(125 + sin($angle)*100))
                            <line x1="150" y1="125" x2="{{ $x }}" y2="{{ $y }}" stroke="var(--muted)" stroke-width="{{ min(5, 1 + log($link['weight'])) }}"/>
                            <a href="{{ route('atlas', ['topic'=>$link['topic']->id]) }}" tabindex="-1">
                                <circle cx="{{ $x }}" cy="{{ $y }}" r="21" fill="var(--canvas)" stroke="var(--action)" stroke-width="2"/>
                                <text x="{{ $x }}" y="{{ $y+5 }}" text-anchor="middle" fill="var(--ink)">{{ $index+1 }}</text>
                            </a>
                        @endforeach
                        <circle cx="150" cy="125" r="26" fill="var(--action)"/>
                        <path d="M138 119l12-6 12 6-12 6zM138 126l12 6 12-6M138 133l12 6 12-6" stroke="var(--on-action)" fill="none" stroke-width="2"/>
                    </svg>
                    <ol>@foreach($links as $link)
                        <li><a class="study-source" href="{{ route('atlas', ['topic'=>$link['topic']->id]) }}"><span>{{ $loop->iteration }} · {{ $link['topic']->name }}</span><small>{{ $link['weight'] }} {{ __('messages.questions') }}</small></a></li>
                    @endforeach</ol>
                </div>
            @else
                <p>{{ __('topics.no_links') }}</p>
            @endif
        </section>
        <section class="study-panel">
            <div class="study-row"><h2>{{ __('study.gap') }}</h2><a class="study-link" href="{{ route('questions.index', ['category'=>$focus->id,'sort'=>'unanswered']) }}">{{ __('messages.view_all') }}</a></div>
            @forelse($open as $post)
                <a class="study-source" href="{{ route('questions.show', $post) }}">{{ $post->title }}<small>{{ $post->created_at->diffForHumans() }}</small></a>
            @empty<p>{{ __('messages.no_questions') }}</p>@endforelse
        </section>
    @else<p>{{ __('messages.no_questions') }}</p>@endif
</div>
@endsection
