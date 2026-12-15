@extends('layouts.app')
@section('title', __('messages.questions'))
@section('content')
<div class="study-wrap">
    <div class="study-row">
        <h1>{{ __('messages.all_questions') }} <small>{{ $questions->total() }}</small></h1>
        @can('create', App\Models\Question::class)<a class="study-button" href="{{ route('questions.ask') }}">{{ __('messages.ask_question') }}</a>@endcan
    </div>
    <form class="study-search" role="search" action="{{ route('questions.index') }}">
        <input type="search" name="q" maxlength="180" value="{{ $term }}" aria-label="{{ __('messages.search') }}" placeholder="{{ __('messages.search_placeholder') }}">
        <select name="category" aria-label="{{ __('messages.category') }}">
            <option value="">{{ __('messages.all_categories') }}</option>
            @foreach($categories as $category)
                <option value="{{ $category->id }}" @selected(request()->integer('category') === $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @if(request('author'))<input type="hidden" name="author" value="{{ request('author') }}">@endif
        @if(request('sort') && $sort !== 'relevance')<input type="hidden" name="sort" value="{{ $sort }}">@endif
        <details class="basis-full" @if(request('since') || request('language')) open @endif>
            <summary class="study-link">{{ __('topics.filters') }}</summary>
            <div class="study-row">
                <label>{{ __('topics.since') }} (UTC) <input type="date" name="since" value="{{ request('since') }}"></label>
                <label>{{ __('topics.language') }} <select name="language"><option value="">{{ __('topics.any') }}</option>
                    @foreach(['tj'=>'Тоҷикӣ','ru'=>'Русский','en'=>'English'] as $code=>$name)<option value="{{ $code }}" @selected(request('language') === $code)>{{ $name }}</option>@endforeach
                </select></label>
            </div>
        </details>
        <button class="study-button"><x-nav-icon name="search"/>{{ __('messages.search') }}</button>
    </form>
    <nav class="study-tabs" aria-label="{{ __('messages.sort_questions') }}">
        @foreach(['relevance'=>'study.relevance','latest'=>'messages.sort_latest','popular'=>'messages.sort_popular','solved'=>'study.solved','unanswered'=>'messages.sort_unanswered','followed'=>'topics.followed'] as $key=>$label)
            @continue($key === 'followed' && !auth()->user()?->isRole('student'))
            @continue($key === 'relevance' && $term === '')
            <a href="{{ route('questions.index', [...request()->only('q','category','author','since','language'), 'sort'=>$key]) }}" @if($sort === $key) aria-current="page" @endif>{{ __($label) }}</a>
        @endforeach
        @if(request()->hasAny(['category', 'q', 'author', 'since', 'language']))<a href="{{ route('questions.index') }}">{{ __('messages.clear') }}</a>@endif
    </nav>
    <div class="study-list">
        @forelse($questions as $question)
            <x-question-row :question="$question" :saved="$saved"/>
        @empty
            <div class="study-panel"><h2>{{ __('messages.no_questions') }}</h2><p>{{ __('messages.no_questions_help') }}</p><a class="study-link" href="{{ route('questions.index') }}">{{ __('messages.clear') }}</a></div>
        @endforelse
    </div>
    {{ $questions->links() }}
</div>
@endsection
