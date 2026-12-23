@props(['subject'])
<span class="home-symbol" data-subject="{{ $subject }}" aria-hidden="true">
    <svg viewBox="0 0 36 36" fill="none" stroke="#211e29" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false">
        @switch($subject)
            @case('programming')
                <rect x="3" y="6" width="30" height="24" rx="4" fill="#ff944e"/>
                <path d="M3 13h30v13a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4Z" fill="#fff9ea"/>
                <path d="M8 9.5h.2m3.8 0h.2"/>
                <path d="m10 18 4 3.5-4 3.5m8 0h7" stroke-width="2.5"/>
                @break
            @case('languages')
                <path d="M16 13h12a5 5 0 0 1 5 5v5a5 5 0 0 1-5 5v4l-6-4h-6a5 5 0 0 1-5-5v-5a5 5 0 0 1 5-5Z" fill="#fff9ea"/>
                <path d="M8 5h11a5 5 0 0 1 5 5v6a5 5 0 0 1-5 5h-5l-6 5v-5a5 5 0 0 1-5-5v-6a5 5 0 0 1 5-5Z" fill="#60d9ac"/>
                <path d="M8.5 13h.1m4.9 0h.1m4.9 0h.1" stroke-width="2.8"/>
                @break
            @case('mathematics')
                <rect x="7" y="3" width="22" height="30" rx="4" fill="#ffc84f"/>
                <rect x="11" y="7" width="14" height="7" rx="1.5" fill="#fff9ea"/>
                <path d="M11.5 20h4m-2-2v4m7-2h4m-13 5 4 4m0-4-4 4m9-3.5h4m-4 3h4" stroke-width="1.8"/>
                @break
            @case('physics')
                <ellipse cx="18" cy="18" rx="16" ry="6.5" transform="rotate(-45 18 18)"/>
                <ellipse cx="18" cy="18" rx="16" ry="6.5" transform="rotate(45 18 18)"/>
                <circle cx="18" cy="18" r="4.5" fill="#59adff"/>
                <circle cx="27" cy="6" r="2.7" fill="#ff9647"/>
                <circle cx="5.5" cy="25" r="2.3" fill="#fff9ea"/>
                @break
            @case('all')
                <path d="M5 16 18 11l13 5v10l-13 6-13-6a5.5 5.5 0 0 1 0-10Z" fill="#ff9053"/>
                <path d="m18 24 13-6q-2 4 0 8l-13 6q-2-4 0-8Z" fill="#fff9ea"/>
                <path d="m5 16 13 6 13-6"/>
                <path d="m5 10 13-6 13 6v7l-13 6-13-6q-3-3.5 0-7Z" fill="#af98ff"/>
                <path d="m18 16 13-6q-2 3.5 0 7l-13 6q-2-3.5 0-7Z" fill="#fff9ea"/>
                <path d="m5 10 13 6"/>
                @break
            @default
                <path d="m18 3 7 12H11Z" fill="#ac92fa"/>
                <rect x="4" y="20" width="11" height="11" rx="2" fill="#fff9ea"/>
                <circle cx="25.5" cy="25.5" r="6" fill="#ff9859"/>
        @endswitch
    </svg>
</span>
