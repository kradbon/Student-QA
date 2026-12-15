@extends('layouts.app')
@section('title', __('messages.dashboard'))
@section('content')
<div class="dashboard-hero dashboard-hero--student flex flex-wrap items-end justify-between gap-5"><div class="min-w-0"><p class="eyebrow">{{ __('messages.student_dashboard') }}</p><h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ __('messages.welcome') }}, {{ auth()->user()->name }}</h1><p class="mt-2 max-w-2xl text-sm leading-6">{{ __('messages.dashboard_intro') }}</p></div><a class="btn-primary" href="{{ route('student.questions.create') }}"><span aria-hidden="true">+</span>{{ __('messages.ask_question') }}</a></div>
@unless(auth()->user()->onboarded_at)
    <form class="study-panel mt-6" method="post" action="{{ route('student.onboard') }}">@csrf
        <h2>{{ __('apex.onboarding') }}</h2>
        <div class="study-row">
            @foreach($choices as $choice)
                <label><input type="checkbox" name="topics[]" value="{{ $choice->id }}"> {{ $choice->name }}</label>
            @endforeach
        </div>
        <button class="study-button">{{ __('messages.save_changes') }}</button>
        <button class="study-link" type="submit" name="skip" value="1">{{ __('apex.skip') }}</button>
    </form>
@endunless
<section class="study-panel mt-6">
    <div class="study-row"><h2>{{ __('study.continue') }}</h2>
        <a class="study-link" href="{{ route('study.index') }}">{{ __('study.library') }}</a>
    </div>
    @forelse($saved as $item)
        <a class="study-source" href="{{ $item->sourceUrl() }}">{{ $item->question->title }}</a>
    @empty
        <p>{{ __('study.empty') }}</p>
    @endforelse
    @if($due)<a class="study-button" href="{{ route('study.review') }}">{{ __('study.review') }} · {{ $due }}</a>@endif
</section>
<section class="study-panel mt-6">
    <div class="study-row"><h2>{{ __('topics.match') }}</h2><a class="study-link" href="{{ route('atlas') }}">{{ __('topics.atlas') }}</a></div>
    @forelse($gaps as $gap)
        <a class="study-source" href="{{ route('questions.show', $gap) }}">{{ $gap->title }}<small>{{ $gap->category->name }} @if($expertise->contains($gap->category_id)) · {{ __('topics.expert') }} @endif</small></a>
    @empty<p>{{ __('messages.no_questions') }}</p>@endforelse
</section>
<section class="mt-8 grid gap-4 sm:grid-cols-3" aria-label="{{ __('messages.activity_summary') }}">
    @foreach([['label'=>__('messages.reputation'),'value'=>auth()->user()->reputation,'icon'=>'history'], ['label'=>__('messages.my_questions'),'value'=>$questionCount,'icon'=>'questions'], ['label'=>__('messages.my_answers'),'value'=>$answerCount,'icon'=>'content']] as $metric)<article class="metric-card surface p-5 sm:p-6"><div class="flex items-center gap-3"><span class="metric-card__icon"><x-nav-icon :name="$metric['icon']" /></span><p class="text-sm font-medium text-slate-600">{{ $metric['label'] }}</p></div><p class="mt-4 text-3xl font-semibold tabular-nums tracking-tight text-slate-950">{{ number_format($metric['value']) }}</p></article>@endforeach
</section>
<div class="mt-8 grid items-start gap-6 lg:grid-cols-2">
    <section class="surface overflow-hidden"><div class="flex items-center justify-between border-b border-slate-200 px-5 py-4"><h2 class="font-semibold text-slate-950">{{ __('messages.my_questions') }}</h2><a class="text-sm font-semibold text-orange-800 hover:underline" href="{{ route('student.questions') }}">{{ __('messages.view_all') }}</a></div><div class="divide-y divide-slate-200">@forelse($questions as $question)<a class="block px-5 py-4 hover:bg-slate-50" href="{{ route('questions.show', $question) }}"><span class="font-medium text-slate-900">{{ $question->title }}</span><span class="mt-1 flex flex-wrap gap-x-3 text-xs text-slate-600"><span>{{ $question->category->name }}</span><span>{{ __('messages.status_'.$question->status) }}</span><time datetime="{{ $question->created_at->toIso8601String() }}">{{ $question->created_at->diffForHumans() }}</time></span></a>@empty<p class="px-5 py-7 text-sm text-slate-600">{{ __('messages.no_my_questions') }}</p>@endforelse</div></section>
    <section class="surface overflow-hidden"><div class="flex items-center justify-between border-b border-slate-200 px-5 py-4"><h2 class="font-semibold text-slate-950">{{ __('messages.my_answers') }}</h2><a class="text-sm font-semibold text-orange-800 hover:underline" href="{{ route('student.answers') }}">{{ __('messages.view_all') }}</a></div><div class="divide-y divide-slate-200">@forelse($answers as $answer)<a class="block px-5 py-4 hover:bg-slate-50" href="{{ route('questions.show', $answer->question) }}#answer-{{ $answer->id }}"><span class="font-medium text-slate-900">{{ Str::limit($answer->body, 110) }}</span><span class="mt-1 block text-xs text-slate-600">{{ __('messages.question') }}: {{ $answer->question->title }} · {{ $answer->created_at->diffForHumans() }}</span></a>@empty<p class="px-5 py-7 text-sm text-slate-600">{{ __('messages.no_my_answers') }}</p>@endforelse</div></section>
</div>
<div class="mt-6 grid items-start gap-6 lg:grid-cols-2">
    <section class="surface overflow-hidden"><div class="flex items-center justify-between border-b border-slate-200 px-5 py-4"><h2 class="font-semibold text-slate-950">{{ __('messages.notifications') }}</h2><a class="text-sm font-semibold text-orange-800 hover:underline" href="{{ route('notifications.index') }}">{{ __('messages.view_all') }}</a></div><div class="divide-y divide-slate-200">@forelse($notifications as $notification)<a href="{{ \App\Notifications\PlatformNotification::destination($notification->data) }}" class="block px-5 py-4 text-sm {{ $notification->read_at ? 'text-slate-600' : 'font-semibold text-slate-900' }}">{{ $notification->data['message'] ?? __('messages.notification') }}<span class="mt-1 block text-xs font-normal text-slate-500">{{ $notification->created_at->diffForHumans() }}</span></a>@empty<p class="px-5 py-7 text-sm text-slate-600">{{ __('messages.no_notifications') }}</p>@endforelse</div></section>
    <section class="surface overflow-hidden"><h2 class="border-b border-slate-200 px-5 py-4 font-semibold text-slate-950">{{ __('messages.reputation_activity') }}</h2><div class="divide-y divide-slate-200">@forelse($reputationActivity as $entry)<div class="flex items-center justify-between gap-4 px-5 py-4 text-sm"><span class="text-slate-700">{{ __('messages.reason_'.$entry->reason) }}</span><span class="font-semibold tabular-nums {{ $entry->points >= 0 ? 'text-orange-800' : 'text-orange-800' }}">{{ $entry->points > 0 ? '+' : '' }}{{ $entry->points }}</span></div>@empty<p class="px-5 py-7 text-sm text-slate-600">{{ __('messages.no_reputation_activity') }}</p>@endforelse</div></section>
</div>
@endsection
