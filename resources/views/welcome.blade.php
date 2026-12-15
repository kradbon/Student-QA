@extends('layouts.app')
@section('title', __('messages.landing_home'))
@section('content')
<div class="study-home">
    <section class="study-hero">
        <div>
            <p class="study-kicker">{{ __('messages.landing_badge') }}</p>
            <h1>{{ __('messages.landing_headline') }}</h1>
            <p>{{ __('messages.landing_description') }}</p>
            <form class="study-search" role="search" action="{{ route('questions.index') }}">
                <input name="q" type="search" maxlength="180" aria-label="{{ __('messages.search') }}" placeholder="{{ __('messages.search_placeholder') }}">
                <button class="study-button"><x-nav-icon name="search"/>{{ __('messages.search') }}</button>
            </form>
            <div class="study-topics">
                @foreach($topics as $topic)<a href="{{ route('questions.index', ['category'=>$topic->id]) }}">{{ $topic->name }}</a>@endforeach
            </div>
        </div>
        @php($spotlight = $solved ?? $recentQuestions->first())
        <div class="study-spot">
            @if($spotlight)
                <div class="study-meta"><x-nav-icon :name="$solved ? 'check' : 'questions'"/>{{ $solved ? __('study.latest_solved') : __('messages.latest_questions') }}</div>
                <h2><a href="{{ route('questions.show', $spotlight) }}">{{ $spotlight->title }}</a></h2>
                <p>{{ Str::limit($spotlight->body, 180) }}</p>
                @if($solved)
                    <blockquote><strong>{{ __('messages.accepted_answer') }}</strong><br>{{ Str::limit($solved->acceptedAnswer->body, 180) }}</blockquote>
                @endif
                <a class="study-link" href="{{ route('questions.show', $spotlight) }}">{{ __('messages.open') }} <x-nav-icon name="arrow"/></a>
            @else
                <div class="study-meta">{{ __('messages.landing_preview_subtitle') }}</div>
                <h2>{{ __('messages.landing_preview_title') }}</h2>
                <p>{{ __('messages.landing_preview_question') }}</p>
                <blockquote>{{ __('messages.landing_preview_answer') }}</blockquote>
            @endif
        </div>
    </section>
    <dl class="study-stats">
        @foreach($communityStats as $key => $count)
            <div><dt>{{ __('messages.'.($key === 'students' ? 'total_students' : $key)) }}</dt><dd>{{ number_format($count) }}</dd></div>
        @endforeach
    </dl>
    <section>
        <div class="study-row"><h2>{{ __('messages.landing_questions_heading') }}</h2>
            <a class="study-link" href="{{ route('questions.index') }}">{{ __('messages.landing_view_all_questions') }} <x-nav-icon name="arrow"/></a>
        </div>
        @forelse($recentQuestions as $post)
            <a class="study-source" href="{{ route('questions.show', $post) }}"><span>{{ $post->title }}</span><small>{{ $post->category->name }} · {{ $post->answers_count }} {{ __('messages.answers') }}</small></a>
        @empty
            <p>{{ __('messages.landing_questions_empty') }}</p>
        @endforelse
    </section>
    <section>
        <h2>{{ __('messages.landing_how_heading') }}</h2>
        <ol class="study-steps">
            @foreach(['ask','discuss','grow'] as $step)
                <li><strong>0{{ $loop->iteration }}</strong><h3>{{ __('messages.landing_step_'.$step) }}</h3><p>{{ __('messages.landing_step_'.$step.'_text') }}</p></li>
            @endforeach
        </ol>
    </section>
    <section class="study-row"><h2>{{ __('messages.landing_cta_heading') }}</h2>
        <a class="study-button" href="{{ route($registrationOpen ? 'register' : 'login') }}">{{ $registrationOpen ? __('messages.landing_primary_cta') : __('messages.login') }}</a>
    </section>
</div>
@endsection
