@extends('layouts.app')
@section('title', __('messages.profile'))
@section('content')
<div class="mx-auto max-w-2xl"><p class="eyebrow">{{ __('messages.account') }}</p><h1 class="mt-2 text-2xl font-semibold tracking-tight text-slate-950">{{ __('messages.profile') }}</h1>
<form method="post" enctype="multipart/form-data" action="{{ route('profile.update') }}" class="surface mt-6 space-y-6 p-5 sm:p-7">@csrf @method('PUT')
    <section class="flex flex-wrap items-center gap-5 border-b border-slate-200 pb-6"><div class="grid size-20 shrink-0 place-items-center overflow-hidden rounded-full bg-orange-100 text-xl font-bold text-orange-900">@if(auth()->user()->avatar_path)<img src="{{ asset('storage/'.auth()->user()->avatar_path) }}" alt="{{ __('messages.profile_avatar') }}" class="size-full object-cover">@else{{ Str::upper(Str::substr(auth()->user()->name, 0, 1)) }}@endif</div><div class="min-w-0 flex-1"><label for="avatar" class="block text-sm font-semibold text-slate-900">{{ __('messages.profile_avatar') }}</label><p class="mt-1 text-sm text-slate-600">{{ __('messages.avatar_help') }}</p><input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp" class="mt-3 block w-full rounded-lg border border-slate-300 bg-white p-2 text-sm text-slate-800 file:mr-3 file:rounded-md file:border-0 file:bg-orange-100 file:px-3 file:py-2 file:font-semibold file:text-orange-900">@if(auth()->user()->avatar_path)<label class="mt-3 flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="remove_avatar" value="1" class="size-4 rounded border-slate-300">{{ __('messages.remove_avatar') }}</label>@endif</div></section>
    <div class="grid gap-5 sm:grid-cols-2"><label class="block text-sm font-semibold text-slate-800">{{ __('messages.name') }}<input name="name" maxlength="120" required class="mt-1.5 min-h-11 w-full rounded-lg border px-3.5 py-2.5" value="{{ old('name', auth()->user()->name) }}"></label><label class="block text-sm font-semibold text-slate-800">{{ __('messages.email') }}<input type="email" name="email" required class="mt-1.5 min-h-11 w-full rounded-lg border px-3.5 py-2.5" value="{{ old('email', auth()->user()->email) }}"></label></div>
    <label class="block text-sm font-semibold text-slate-800">{{ __('messages.language') }}<select name="locale" class="mt-1.5 min-h-11 w-full rounded-lg border px-3.5 py-2.5">@foreach(['tj'=>'Тоҷикӣ','ru'=>'Русский','en'=>'English'] as $locale=>$label)<option value="{{ $locale }}" @selected(old('locale', auth()->user()->locale) === $locale)>{{ $label }}</option>@endforeach</select></label>
    <label class="flex items-center gap-2"><input type="checkbox" name="public_profile" value="1" @checked(auth()->user()->public_profile)> {{ __('apex.public_profile') }}</label>
    <p class="text-sm">{{ __('apex.email_note') }}</p>
    <section class="border-t border-slate-200 pt-5"><h2 class="font-semibold text-slate-950">{{ __('messages.change_password') }}</h2><p class="mt-1 text-sm text-slate-600">{{ __('messages.password_change_help') }}</p><div class="mt-4 grid gap-4 sm:grid-cols-2"><label class="block text-sm font-semibold text-slate-800">{{ __('messages.current_password') }}<input type="password" name="current_password" autocomplete="current-password" class="mt-1.5 min-h-11 w-full rounded-lg border px-3.5 py-2.5"></label><label class="block text-sm font-semibold text-slate-800">{{ __('messages.new_password') }}<input type="password" name="password" autocomplete="new-password" minlength="8" class="mt-1.5 min-h-11 w-full rounded-lg border px-3.5 py-2.5"></label><label class="block text-sm font-semibold text-slate-800 sm:col-span-2">{{ __('messages.confirm_password') }}<input type="password" name="password_confirmation" autocomplete="new-password" minlength="8" class="mt-1.5 min-h-11 w-full rounded-lg border px-3.5 py-2.5"></label></div></section>
    <div class="flex justify-end border-t border-slate-200 pt-5"><button class="btn-primary" type="submit">{{ __('messages.save_changes') }}</button></div>
</form>
<section class="study-panel mt-6">
    <h2>{{ __('apex.security') }}</h2>
    @if(config('mail.account_delivery') && !auth()->user()->hasVerifiedEmail())
        <form method="post" action="{{ route('verification.send') }}">@csrf<button class="study-link">{{ __('apex.verify') }}</button></form>
    @endif
    <form method="post" action="{{ route('account.manage') }}" class="study-form">@csrf
        <input type="hidden" autocomplete="username" name="username" value="{{ auth()->user()->email }}">
        <label>{{ __('messages.current_password') }}<input type="password" autocomplete="current-password" name="current_password" required></label>
        <div class="flex flex-wrap gap-3">
            <button name="action" value="sessions" class="btn-secondary">{{ __('apex.sessions') }}</button>
            <button name="action" value="export" class="btn-secondary">{{ __('apex.export') }} · JSON</button>
            @if(config('mail.account_delivery') && auth()->user()->hasVerifiedEmail())
                <button name="action" value="challenge" class="btn-secondary">{{ __(auth()->user()->email_challenge?'apex.disable':'apex.enable') }}</button>
            @endif
        </div>
        @if(auth()->user()->isRole('student'))
            <details><summary class="study-link">{{ __('apex.close') }}</summary>
                <p class="my-3">{{ __('apex.retention') }}</p>
                <label><input type="checkbox" name="confirm" value="1"> {{ __('messages.confirm_delete') }}</label>
                <button name="action" value="close" class="btn-secondary mt-3">{{ __('apex.close') }}</button>
            </details>
        @endif
    </form>
</section>
</div>
@endsection
