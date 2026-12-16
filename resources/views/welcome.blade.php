@extends('layouts.app')
@section('title', __('messages.landing_home'))
@section('content')
<div class="study-home">
    <section class="study-hero">
        <div>
            <p class="study-kicker">{{ __('messages.landing_badge') }}</p>
            <h1>{{ __('messages.landing_headline') }}</h1>
            <p>{{ __('messages.landing_description') }}</p>
            <form class="home-search" role="search" action="{{ route('questions.index') }}">
                <x-nav-icon name="search"/>
                <input name="q" type="search" maxlength="180" aria-label="{{ __('messages.search') }}" placeholder="{{ __('messages.search_placeholder') }}">
                <button class="study-button">{{ __('messages.search') }} <x-nav-icon name="arrow"/></button>
            </form>
            <div class="home-shortcuts">
                <a href="{{ route('questions.index', ['sort' => 'solved']) }}"><x-nav-icon name="check"/>{{ __('study.latest_solved') }}</a>
                <a href="{{ route('questions.index', ['sort' => 'unanswered']) }}"><x-nav-icon name="questions"/>{{ __('study.gap') }}</a>
            </div>
        </div>
        <x-home-illustration />
    </section>

    <dl class="home-counts">
        @foreach(['students' => 'users', 'questions' => 'questions', 'answers' => 'check', 'categories' => 'content'] as $key => $icon)
            <div>
                <dt><x-nav-icon :name="$icon"/>{{ __('messages.'.($key === 'students' ? 'total_students' : $key)) }}</dt>
                <dd>{{ number_format($communityStats[$key]) }}</dd>
            </div>
        @endforeach
    </dl>

    @if($topics->isNotEmpty())
        <section>
            <div class="home-heading">
                <h2>{{ __('landing.subjects') }}</h2>
                <a class="study-link" href="{{ route('atlas') }}">{{ __('topics.atlas') }} <x-nav-icon name="arrow"/></a>
            </div>
            <div class="home-subjects">
                @foreach($topics as $topic)
                    <a href="{{ route('questions.index', ['category' => $topic->id]) }}">
                        <span class="home-symbol" aria-hidden="true">{{ ['programming' => '</>', 'mathematics' => '∑', 'physics' => 'λ', 'languages' => 'Aa'][$topic->slug] ?? '#' }}</span>
                        {{ $topic->name }}
                        <x-nav-icon name="arrow"/>
                    </a>
                @endforeach
                @if($topics->count() < 6)
                    <a href="{{ route('community.tags') }}"><span class="home-symbol"><x-nav-icon name="dashboard"/></span>{{ __('landing.all_subjects') }}<x-nav-icon name="arrow"/></a>
                @endif
            </div>
        </section>
    @endif

    <section>
        <div class="home-heading">
            <h2>{{ __('messages.landing_questions_heading') }}</h2>
            <a class="study-link" href="{{ route('questions.index') }}">{{ __('messages.landing_view_all_questions') }} <x-nav-icon name="arrow"/></a>
        </div>
        <div class="home-discussions">
            <div>
                @forelse($recentQuestions as $post)
                    <a class="home-question" href="{{ route('questions.show', $post) }}">
                        <span>{{ $post->category->name }} <span>{{ __('messages.answers') }} · {{ $post->answers_count }}</span></span>
                        <strong>{{ $post->title }}</strong>
                        <x-nav-icon name="arrow"/>
                    </a>
                @empty
                    <div class="home-first">
                        <h3>{{ __('messages.landing_step_ask') }}</h3>
                        <p>{{ __('messages.landing_questions_empty') }}</p>
                        <a class="study-link" href="{{ route($registrationOpen ? 'register' : 'login') }}">
                            {{ $registrationOpen ? __('messages.register') : __('messages.login') }} <x-nav-icon name="arrow"/>
                        </a>
                    </div>
                @endforelse
            </div>
            <article class="study-spot">
                @if($solved)
                    <div class="study-solved"><x-nav-icon name="check"/>{{ __('study.latest_solved') }}</div>
                    <h3><a href="{{ route('questions.show', $solved) }}">{{ $solved->title }}</a></h3>
                    <p>{{ Str::limit($solved->body, 150) }}</p>
                    <blockquote><strong>{{ __('messages.accepted_answer') }}</strong>{{ Str::limit($solved->acceptedAnswer->body, 180) }}</blockquote>
                    <a class="study-link" href="{{ route('questions.show', $solved) }}">{{ __('messages.open') }} <x-nav-icon name="arrow"/></a>
                @else
                    <div class="study-meta"><x-nav-icon name="questions"/>{{ __('messages.landing_preview_subtitle') }}</div>
                    <h3>{{ __('messages.landing_preview_title') }}</h3>
                    <p>{{ __('messages.landing_preview_body') }}</p>
                    <blockquote>{{ __('messages.landing_preview_answer') }}</blockquote>
                @endif
            </article>
        </div>
    </section>

    <section>
        <div class="home-heading"><h2>{{ __('messages.landing_how_heading') }}</h2></div>
        <ol class="study-steps">
            @foreach(['ask' => 'questions', 'discuss' => 'users', 'grow' => 'leaderboard'] as $step => $icon)
                <li>
                    <div><x-nav-icon :name="$icon"/><span aria-hidden="true">0{{ $loop->iteration }}</span></div>
                    <h3>{{ __('messages.landing_step_'.$step) }}</h3>
                    <p>{{ __('messages.landing_step_'.$step.'_text') }}</p>
                </li>
            @endforeach
        </ol>
    </section>

    <section class="home-practice">
        <div>
            <p class="study-kicker">{{ __('study.review') }}</p>
            <h2>{{ __('landing.practice') }}</h2>
            <p>{{ __('landing.practice_body') }}</p>
            <a class="study-link" href="{{ route('paths.index') }}">{{ __('paths.title') }} <x-nav-icon name="arrow"/></a>
        </div>
        <div class="home-card">
            <span><x-nav-icon name="bookmark"/>{{ __('landing.sample') }}</span>
            <h3>{{ __('landing.prompt') }}</h3>
            <details>
                <summary><span>{{ __('study.reveal') }}</span><span>{{ __('landing.hide') }}</span><x-nav-icon name="plus"/></summary>
                <p>{{ __('landing.solution') }}</p>
            </details>
        </div>
    </section>

    <section class="home-faq">
        <div>
            <h2>{{ __('landing.faq') }}</h2>
            <a class="study-link" href="{{ route('community.leaderboard') }}">{{ __('messages.leaderboard') }} <x-nav-icon name="arrow"/></a>
        </div>
        <div>
            @foreach(['account', 'help', 'accepted', 'points', 'private'] as $key)
                <details>
                    <summary>{{ __('landing.'.$key) }} <x-nav-icon name="plus"/></summary>
                    <p>{{ __('landing.'.$key.'_body') }}</p>
                </details>
            @endforeach
        </div>
    </section>

    <section class="home-join">
        <div>
            <h2>{{ __('messages.landing_cta_heading') }}</h2>
            <p>{{ __('messages.landing_cta_text') }}</p>
        </div>
        <a href="{{ route($registrationOpen ? 'register' : 'login') }}">
            {{ $registrationOpen ? __('messages.landing_primary_cta') : __('messages.login') }} <x-nav-icon name="arrow"/>
        </a>
    </section>
</div>
@endsection
