<a class="study-skip" href="#main">{{ __('study.skip') }}</a>
<header class="study-header">
    <div>
        @unless($publicLanding)
            <button hidden type="button" data-collapse class="study-desktop" aria-label="{{ __('messages.open_navigation') }}" aria-controls="rail" aria-expanded="true"><x-nav-icon name="menu"/></button>
        @endunless
        <x-brand/>
        @if($publicLanding)
            <nav class="study-desktop">
                <a href="{{ route('questions.index') }}">{{ __('messages.questions') }}</a>
                <a href="{{ route('atlas') }}">{{ __('topics.atlas') }}</a>
                <a href="{{ route('community.leaderboard') }}">{{ __('messages.leaderboard') }}</a>
            </nav>
        @endif
        <button type="button" class="study-command" data-command hidden aria-keyshortcuts="Control+k Meta+k" title="{{ __('study.commands') }}"><x-nav-icon name="search"/><span class="command-text">{{ __('messages.search') }}</span><kbd>Ctrl K</kbd></button>
        @auth
            @if(auth()->user()->isRole('student'))<a class="study-button study-desktop" href="{{ route('questions.ask') }}"><x-nav-icon name="plus"/>{{ __('messages.ask_question') }}</a>@endif
            <a href="{{ route('notifications.index') }}" aria-label="{{ __('messages.notifications') }} ({{ $unreadCount }})"><x-nav-icon name="bell"/>@if($unreadCount)<b>{{ $unreadCount }}</b>@endif</a>
            <details class="study-desktop">
                <summary aria-label="{{ __('messages.account') }}"><x-user-avatar :user="auth()->user()" size="sm"/></summary>
                <div class="study-popover">
                    <a href="{{ route('profile.edit') }}" class="px-3">{{ __('messages.profile') }}</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button>{{ __('messages.logout') }}</button></form>
                </div>
            </details>
        @else
            <a class="study-desktop" href="{{ route('login') }}">{{ __('messages.login') }}</a>
            @if($registrationOpen)<a class="study-button study-desktop" href="{{ route('register') }}">{{ __('messages.register') }}</a>@endif
        @endauth
        <details data-language>
            <summary aria-label="{{ __('messages.language') }} {{ strtoupper(app()->getLocale()) }}">{{ strtoupper(app()->getLocale()) }}</summary>
            <div class="study-popover">
                @foreach(['tj' => 'Тоҷикӣ', 'ru' => 'Русский', 'en' => 'English'] as $code => $label)
                    <form method="post" action="{{ route('language.update') }}">@csrf<button name="locale" value="{{ $code }}" lang="{{ $code === 'tj' ? 'tg' : $code }}" @if(app()->getLocale() === $code) aria-current="true" @endif>{{ $label }}</button></form>
                @endforeach
            </div>
        </details>
        <details data-appearance hidden>
            <summary aria-label="{{ __('messages.toggle_theme') }}"><x-nav-icon name="theme"/></summary>
            <div class="study-popover">
                @foreach(['system'=>'study.system','light'=>'messages.switch_to_light_theme','dark'=>'messages.switch_to_dark_theme'] as $mode=>$key)
                    <button type="button" data-mode="{{ $mode }}">{{ __($key) }}</button>
                @endforeach
                <button type="button" data-density>{{ __('study.compact') }}</button>
            </div>
        </details>
        <details class="study-mobile">
            <summary aria-label="{{ __('messages.open_navigation') }}"><x-nav-icon name="menu"/></summary>
            <div class="study-popover">@include('layouts.navigation')</div>
        </details>
    </div>
</header>
<dialog class="study-palette" aria-label="{{ __('study.commands') }}" data-palette>
    <form action="{{ route('questions.index') }}" role="search">
        <input autofocus type="search" name="q" maxlength="180" aria-label="{{ __('study.shortcut') }}" placeholder="{{ __('study.shortcut') }}">
        <button aria-label="{{ __('messages.search') }}"><x-nav-icon name="search"/></button>
        <button type="button" data-close aria-label="{{ __('study.close') }}"><x-nav-icon name="close"/></button>
    </form>
    <nav aria-label="{{ __('study.commands') }}"></nav>
</dialog>
