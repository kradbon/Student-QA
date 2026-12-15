@extends('layouts.app')
@section('title', __('messages.notifications'))
@section('content')
<div class="mx-auto max-w-3xl"><div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-2xl font-semibold tracking-tight">{{ __('messages.notifications') }}</h1>@if($notifications->getCollection()->contains(fn ($notification) => ! $notification->read_at))<form method="post" action="{{ route('notifications.read-all') }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:border-orange-400 hover:text-orange-700">{{ __('messages.mark_all_read') }}</button></form>@endif</div>
<details class="study-panel mt-5">
    <summary>{{ __('paths.preferences') }}</summary>
    <form action="{{ route('notifications.preferences') }}" method="post" class="study-form">@csrf @method('PUT')
        @foreach(\App\Notifications\PlatformNotification::OPTIONAL as $kind)
            <label class="flex items-center gap-3"><input type="checkbox" name="events[]" value="{{ $kind }}" @checked(!in_array($kind, auth()->user()->muted_events ?? [], true))> {{ __('paths.'.$kind) }}</label>
        @endforeach
        @foreach(['mention_alerts','topic_alerts'] as $key)
            <label class="flex items-center gap-3"><input type="checkbox" name="{{ $key }}" value="1" @checked(auth()->user()->$key)> {{ __('apex.'.$key) }}</label>
        @endforeach
        <p>{{ __('paths.notice') }}</p>
        <button class="study-button">{{ __('messages.save_changes') }}</button>
    </form>
</details>
<div class="mt-6 divide-y divide-slate-100 rounded-2xl border border-slate-200 bg-white px-5">@forelse($notifications->getCollection()->groupBy(fn($entry)=>$entry->created_at->toDateString()) as $day=>$entries)
    <h2 class="py-3 font-semibold">{{ $day }} · {{ $entries->count() }}</h2>
    @foreach($entries as $notification)
    <div class="flex items-center gap-4 py-4"><div class="min-w-0 flex-1"><p class="{{ $notification->read_at ? 'text-slate-500' : 'font-semibold text-slate-900' }}">{{ $notification->data['message'] ?? __('messages.notification') }}</p><p class="mt-1 text-xs text-slate-400">{{ $notification->created_at->diffForHumans() }}</p></div>@if(!$notification->read_at)<form method="post" action="{{ route('notifications.read', $notification) }}">@csrf<button class="text-sm font-semibold text-orange-700">{{ __('messages.open') }}</button></form>@else<a class="text-sm font-semibold text-orange-700" href="{{ \App\Notifications\PlatformNotification::destination($notification->data) }}">{{ __('messages.open') }}</a>@endif</div>
@endforeach
@empty<div class="py-10 text-center text-slate-500">{{ __('messages.no_notifications') }}</div>@endforelse</div><div class="mt-5">{{ $notifications->links() }}</div></div>
@endsection
