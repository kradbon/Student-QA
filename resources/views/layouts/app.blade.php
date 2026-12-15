<!doctype html>
<html lang="{{ app()->getLocale() === 'tj' ? 'tg' : app()->getLocale() }}">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ __('messages.landing_description') }}">
    <title>@yield('title', __('messages.app_name')) · Student Q&amp;A</title>
    <script nonce="{{ Vite::cspNonce() }}">
        (() => {
            try {
                document.documentElement.dataset.density = localStorage.getItem('student-qa-density') === 'compact' ? 'compact' : 'comfortable';
                const saved = localStorage.getItem('student-qa-theme');
                const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.dataset.theme = saved === 'dark' || saved === 'light' ? saved : (prefersDark ? 'dark' : 'light');
            } catch {
                document.documentElement.dataset.theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
        })();
    </script>
    @unless(app()->environment('testing')) @vite(['resources/css/app.css', 'resources/js/app.js']) @endunless
</head>
<body class="min-h-screen text-slate-900 antialiased">
@php($publicLanding = request()->routeIs('home') && auth()->guest())
@php($unreadCount = auth()->user()?->unreadNotifications()->count() ?? 0)
@include('layouts.topbar')
<div class="mx-auto flex max-w-[1800px] items-start lg:min-h-[calc(100vh-3.75rem)]">
    @unless($publicLanding)<aside id="rail" class="app-sidebar sticky top-[60px] hidden h-[calc(100vh-3.75rem)] w-[230px] shrink-0 overflow-y-auto border-r border-slate-200 bg-white px-4 py-6 lg:block">@include('layouts.navigation')</aside>@endunless
    <div class="min-w-0 flex-1">
            <main id="main" tabindex="-1" data-clear-draft="{{ session('clear_draft') ? auth()->id().'-'.session('clear_draft') : '' }}" data-copy="{{ __('study.copy') }}" data-copied="{{ __('study.copied') }}" data-error="{{ __('study.failure') }}" data-show-password="{{ __('study.password') }}" data-hide-password="{{ __('study.hide_password') }}" @class(['app-main mx-auto min-h-[calc(100vh-3.75rem)] max-w-[1600px] px-4 py-7 sm:px-6 lg:px-8 lg:py-8', 'page-landing' => $publicLanding, 'page-student-dashboard' => request()->routeIs('student.dashboard'), 'page-admin-dashboard' => request()->routeIs('admin.dashboard'), 'page-moderator-dashboard' => request()->routeIs('moderator.dashboard'), 'page-questions' => request()->routeIs('questions.index'), 'page-question-detail' => request()->routeIs('questions.show'), 'page-moderation' => request()->routeIs('moderator.queue', 'moderator.history', 'moderator.content', 'moderator.users.*'), 'page-admin-management' => request()->routeIs('admin.users.*', 'admin.content.*', 'admin.categories.*', 'admin.settings.*'), 'page-profile' => request()->routeIs('profile.*'), 'page-community-users' => request()->routeIs('community.users'), 'page-community-tags' => request()->routeIs('community.tags'), 'page-leaderboard' => request()->routeIs('community.leaderboard')])>
            @if(session('success'))<div class="mb-5 rounded-lg border border-orange-200 bg-orange-50 px-4 py-3 text-sm font-medium text-orange-950" role="status">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="mb-5 rounded-lg border border-orange-300 bg-orange-50 px-4 py-3 text-sm font-medium text-orange-950" role="alert">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="mb-5 rounded-lg border border-orange-300 bg-orange-50 px-4 py-3 text-sm text-orange-950" role="alert"><p class="font-semibold">{{ __('messages.form_errors') }}</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            @yield('content')
        </main>
        <footer class="study-footer"><x-brand/><a href="{{ route('questions.index') }}">{{ __('messages.questions') }}</a><a href="{{ route('community.tags') }}">{{ __('messages.categories') }}</a></footer>
    </div>
</div>
</body>
</html>
