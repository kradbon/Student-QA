@props(['name'])
<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('map')<path d="m3 5 6-2 6 2 6-2v16l-6 2-6-2-6 2ZM9 3v16m6-14v16"/>@break
        @case('dashboard')<rect x="3" y="3" width="8" height="8" rx="1.5"/><rect x="13" y="3" width="8" height="5" rx="1.5"/><rect x="13" y="10" width="8" height="11" rx="1.5"/><rect x="3" y="13" width="8" height="8" rx="1.5"/>@break
        @case('questions')<path d="M7 3.5h7l4 4V20a1 1 0 0 1-1 1H7a2 2 0 0 1-2-2V5.5a2 2 0 0 1 2-2Z"/><path d="M14 3.5V8h4M8.5 12h7M8.5 16h7"/>@break
        @case('plus')<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>@break
        @case('bell')<path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/>@break
        @case('user')<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>@break
        @case('moderation')<path d="m12 3 8 3v5c0 5-3.4 8-8 10-4.6-2-8-5-8-10V6l8-3Z"/><path d="m9 12 2 2 4-4"/>@break
        @case('users')<path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2M9.5 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM17 11a4 4 0 0 0 0-8M21 21v-2a4 4 0 0 0-3-3.87"/>@break
        @case('history')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2M4 5v4h4"/>@break
        @case('leaderboard')<path d="M4 20h16M6 17v-4h3v4m3 0V7h3v10m3 0v-7h3v7"/><path d="m5 8 4-3 4 1 5-4"/>@break
        @case('tag')<path d="M20 13 13 20a2 2 0 0 1-3 0l-6-6V4h10l6 6a2 2 0 0 1 0 3Z"/><circle cx="8" cy="8" r="1"/>@break
        @case('settings')<circle cx="12" cy="12" r="3"/><path d="M10 3h4l.6 2.1 2.2 1.3 2.1-.6 2 3.5-1.6 1.5v2.4l1.6 1.5-2 3.5-2.1-.6-2.2 1.3L14 21h-4l-.6-2.1-2.2-1.3-2.1.6-2-3.5 1.6-1.5v-2.4L3.1 9.3l2-3.5 2.1.6 2.2-1.3z"/>@break
        @case('content')<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>@break
        @case('flag')<path d="M5 21V4m0 1c6-4 8 4 14 0v10c-6 4-8-4-14 0"/>@break
        @case('logout')<path d="M10 17l5-5-5-5M15 12H3M12 3h6a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3h-6"/>@break
        @case('network')<circle cx="12" cy="5" r="3"/><circle cx="5" cy="18" r="3"/><circle cx="19" cy="18" r="3"/><path d="m10.5 8-4 7m7-7 4 7M8 18h8"/>@break
        @case('theme')<circle cx="12" cy="12" r="9"/><path fill="currentColor" stroke="none" d="M12 3a9 9 0 0 1 0 18Z"/>@break
        @case('bookmark')<path d="M5 4a1 1 0 0 1 1-1h12a1 1 0 0 1 1 1v17l-7-5-7 5Z"/>@break
        @case('search')<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>@break
        @case('check')<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>@break
        @case('menu')<path d="M3 6h18M3 12h18M3 18h18"/>@break
        @case('link')<path d="m9 15 6-6m-5-3 2-2a5.66 5.66 0 0 1 8 8l-2 2M6 10l-2 2a5.66 5.66 0 0 0 8 8l2-2"/>@break
        @case('arrow')<path d="M4 12h16m-7-7 7 7-7 7"/>@break
        @case('close')<path d="m6 6 12 12M18 6 6 18"/>@break
        @case('eye')<path d="M2 12q10-16 20 0-10 16-20 0Z"/><circle cx="12" cy="12" r="3"/>@break
        @default<circle cx="12" cy="12" r="9"/>
    @endswitch
</svg>
