@props(['name'])
<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('dashboard') <rect x="4" y="4" width="7" height="9" rx="1.5"/><rect x="13" y="4" width="7" height="5" rx="1.5"/><rect x="13" y="11" width="7" height="9" rx="1.5"/><rect x="4" y="15" width="7" height="5" rx="1.5"/> @break
        @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
        @case('list') <path d="M9 6h11M9 12h11M9 18h11M4.5 6h.01M4.5 12h.01M4.5 18h.01"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('ssl') <rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3M12 15v1.5"/> @break
        @case('domain') <circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c5 5 5 12 0 17M12 3.5c-5 5-5 12 0 17"/> @break
        @case('subscription') <path d="M4 11a7 7 0 0 1 12-4.5L19 9M19 4.5V9h-4.5M20 13a7 7 0 0 1-12 4.5L5 15M5 19.5V15h4.5"/> @break
        @case('refresh') <path d="M19.5 12a7.5 7.5 0 1 1-2.2-5.3L20 9.5M20 4.5v5h-5"/> @break
        @case('edit') <path d="M5 19l.8-3.6L16 5.2a1.7 1.7 0 0 1 2.4 0l.4.4a1.7 1.7 0 0 1 0 2.4L8.6 18.2 5 19z"/> @break
        @case('trash') <path d="M5 7h14M10 7V4.5h4V7M7 7l.8 12.5h8.4L17 7M10.5 11v5M13.5 11v5"/> @break
        @case('search') <circle cx="11" cy="11" r="6"/><path d="M15.5 15.5L20 20"/> @break
        @case('logout') <path d="M14 5H7a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h7M11 12h9M17 9l3 3-3 3"/> @break
        @case('check') <circle cx="12" cy="12" r="8.5"/><path d="M8.5 12.2l2.4 2.4 4.6-5"/> @break
        @case('clock') <circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/> @break
        @case('expired') <circle cx="12" cy="12" r="8.5"/><path d="M9.2 9.2l5.6 5.6M14.8 9.2l-5.6 5.6"/> @break
        @case('alert') <path d="M12 4.5l8.5 14.5h-17L12 4.5zM12 10.5v4M12 16.8h.01"/> @break
    @endswitch
</svg>
