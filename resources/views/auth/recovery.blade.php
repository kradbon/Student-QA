@extends('layouts.app')
@section('title',__('apex.'.$mode))
@section('content')
<div class="auth-panel mx-auto max-w-lg">
    <h1 class="text-2xl font-bold">{{ __('apex.'.$mode) }}</h1>
    <form method="post" class="study-form mt-4" action="{{ route(['forgot'=>'password.email','reset'=>'password.update','challenge'=>'challenge.confirm'][$mode]) }}">@csrf
        @if($mode==='challenge')
            <label>{{ __('apex.code') }}<input type="text" autocomplete="one-time-code" required inputmode="numeric" maxlength="6" name="code"></label>
        @else
            <label>{{ __('messages.email') }}<input type="email" name="email" required autocomplete="email" value="{{ request()->string('email') }}"></label>
            @if($mode==='reset')
                <input type="hidden" name="token" value="{{ $token }}">
                <label>{{ __('messages.new_password') }}<input name="password" type="password" autocomplete="new-password" required minlength="10" maxlength="72"></label>
                <label>{{ __('messages.confirm_password') }}<input name="password_confirmation" type="password" autocomplete="new-password" required></label>
            @endif
        @endif
        <button class="study-button">{{ __('apex.'.$mode) }}</button>
    </form>
</div>
@endsection
