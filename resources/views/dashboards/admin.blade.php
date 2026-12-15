@extends('layouts.app')
@section('title', __('messages.admin_dashboard'))
@section('content')
<div class="dashboard-hero dashboard-hero--admin flex flex-wrap items-end justify-between gap-4"><div><p class="eyebrow">{{ __('messages.admin_dashboard') }}</p><h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ __('messages.platform_overview') }}</h1></div><a class="btn-primary" href="{{ route('admin.users.index') }}">{{ __('messages.manage_users') }}</a></div>
<section class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="{{ __('messages.platform_overview') }}">
@foreach([['label'=>__('messages.total_users'),'value'=>$stats['users'],'icon'=>'users'], ['label'=>__('messages.total_students'),'value'=>$stats['students'],'icon'=>'user'], ['label'=>__('messages.total_questions'),'value'=>$stats['questions'],'icon'=>'questions'], ['label'=>__('messages.total_answers'),'value'=>$stats['answers'],'icon'=>'content'], ['label'=>__('messages.pending_questions'),'value'=>$stats['pending'],'icon'=>'history'], ['label'=>__('messages.reported_content'),'value'=>$stats['reports'],'icon'=>'flag'], ['label'=>__('messages.total_reputation'),'value'=>$stats['reputation'],'icon'=>'moderation'], ['label'=>__('messages.categories'),'value'=>$categories,'icon'=>'tag']] as $metric)<article class="metric-card surface p-5"><div class="flex items-center gap-3"><span class="metric-card__icon"><x-nav-icon :name="$metric['icon']" /></span><p class="text-sm font-medium text-slate-600">{{ $metric['label'] }}</p></div><p class="mt-4 text-2xl font-semibold tabular-nums text-slate-950">{{ number_format($metric['value']) }}</p></article>@endforeach
</section>
<section class="study-panel mt-6">
    <h2>{{ __('apex.analytics') }}</h2>
    <form method="get" class="study-row">
        <label>{{ __('apex.from') }} <input class="field" type="date" name="from" value="{{ $period['from']??'' }}"></label>
        <label>{{ __('apex.to') }} <input class="field" type="date" name="to" value="{{ $period['to']??'' }}"></label>
        <button class="study-button">{{ __('messages.apply_action') }}</button>
        <a class="study-link" href="{{ route('admin.dashboard') }}">{{ __('messages.clear') }}</a>
    </form>
    <p>{{ __('apex.range') }}</p>
    <dl class="study-stats">
        <div><dt>{{ __('apex.first') }}</dt><dd>{{ $median===null?'—':number_format($median,1) }}</dd></div>
        <div><dt>{{ __('apex.reviewed') }}</dt><dd>{{ $throughput }}</dd></div>
    </dl>
    <details>
        <summary>{{ __('apex.coverage') }}</summary>
        @foreach($coverage as $topic)<p class="study-row"><span>{{ $topic->name }}</span><span>{{ $topic->solved }} / {{ $topic->total }}</span></p>@endforeach
    </details>
    @if($signals->isNotEmpty())
        <h3 class="font-semibold">{{ __('apex.signals') }}</h3>
        @foreach($signals as $signal)
            <a class="study-source" href="{{ route('moderator.queue') }}#reports">{{ __('messages.'.($signal->reportable_type===\App\Models\Question::class?'question':'answer')) }} #{{ $signal->reportable_id }} · {{ $signal->flags }}</a>
        @endforeach
    @endif
    <h2>{{ __('topics.rate') }}</h2>
    <p>{{ __('study.solved') }} / {{ __('messages.questions') }}</p>
    <dl class="study-stats">
        <div><dt>{{ __('topics.rate') }}</dt><dd>{{ $public ? round(100*$solved/$public, 1).'%' : '—' }}</dd></div>
        <div><dt>{{ __('study.solved') }}</dt><dd>{{ $solved }} / {{ $public }}</dd></div>
        <div><dt>{{ __('study.gap') }}</dt><dd>{{ $gaps }}</dd></div>
        <div><dt>{{ __('topics.stale') }}</dt><dd>{{ $stale }}</dd></div>
    </dl>
</section>
<section class="mt-6"><h2 class="mb-3 font-semibold text-slate-950">{{ __('messages.admin_tools') }}</h2><div class="flex flex-wrap gap-2">@foreach(['users','questions','answers','activity'] as $type)<a class="btn-secondary min-h-10 text-sm" href="{{ route('admin.export', ['type'=>$type,...$period]) }}">{{ __('messages.export_'.$type) }} CSV</a>@endforeach<a class="btn-secondary min-h-10 text-sm" href="{{ route('admin.categories.index') }}">{{ __('messages.manage_categories') }}</a><a class="btn-secondary min-h-10 text-sm" href="{{ route('admin.content.index') }}">{{ __('messages.manage_content') }}</a><a class="btn-secondary min-h-10 text-sm" href="{{ route('admin.settings.edit') }}">{{ __('messages.settings') }}</a><a class="btn-secondary min-h-10 text-sm" href="{{ route('moderator.queue') }}">{{ __('messages.moderation_queue') }}</a></div></section>
<div class="mt-6 grid items-start gap-5 lg:grid-cols-2"><section class="surface overflow-hidden"><h2 class="border-b border-slate-200 px-5 py-4 font-semibold text-slate-950">{{ __('messages.recent_questions') }}</h2><div class="divide-y divide-slate-200">@forelse($recentQuestions as $question)<a class="flex flex-wrap items-center justify-between gap-2 px-5 py-4 hover:bg-slate-50" href="{{ route('questions.show', $question) }}"><span class="font-medium text-slate-900">{{ Str::limit($question->title, 85) }}</span><span class="text-xs text-slate-600">{{ __('messages.status_'.$question->status) }}</span></a>@empty<p class="px-5 py-7 text-sm text-slate-600">{{ __('messages.no_questions') }}</p>@endforelse</div></section>
<section class="surface overflow-hidden"><h2 class="border-b border-slate-200 px-5 py-4 font-semibold text-slate-950">{{ __('messages.recent_moderation') }}</h2><div class="divide-y divide-slate-200">@forelse($recentLogs as $log)<p class="px-5 py-4 text-sm text-slate-700"><strong class="font-semibold text-slate-900">{{ $log->moderator->name }}</strong> · {{ __('messages.action_'.$log->action) }}<time class="mt-1 block text-xs text-slate-500">{{ $log->created_at->diffForHumans() }}</time></p>@empty<p class="px-5 py-7 text-sm text-slate-600">{{ __('messages.no_moderation') }}</p>@endforelse</div></section></div>
@endsection
