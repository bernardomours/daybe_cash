@props(['name'])

<svg {{ $attributes->class('size-5 shrink-0') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('eye') <path d="M2.5 12S6 5.5 12 5.500S21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12Z"/><circle cx="12" cy="12" r="2.800"/> @break
        @case('eye-off') <path d="M4 4l16 16M10 5.700a9 9 0 0 1 2-.2c6 0 9.500 6.500 9.500 6.500a17 17 0 0 1-3 3.700M6.300 7.200A16.500 16.500 0 0 0 2.500 12S6 18.500 12 18.500c1.500 0 2.900-.4 4-1"/> @break
        @case('plus') <path d="M12 5v14M5 12h14"/> @break
        @case('arrow') <path d="M7 17 17 7M8 7h9v9"/> @break
        @case('up') <path d="M12 19V5M6 11l6-6 6 6"/> @break
        @case('down') <path d="M12 5v14M6 13l6 6 6-6"/> @break
        @case('left') <path d="m14 6-6 6 6 6"/> @break
        @case('right') <path d="m10 6 6 6-6 6"/> @break
        @case('check') <path d="m5 12.500 4.500 4.500L19 7.500"/> @break
        @case('close') <path d="M6 6l12 12M18 6 6 18"/> @break
        @case('edit') <path d="M4 20h4L19 9a2.800 2.800 0 0 0-4-4L4 16v4ZM13.500 6.500l4 4"/> @break
        @case('trash') <path d="M5 7h14M10 7V5h4v2M7 7l1 13h8l1-13"/> @break
        @case('lock') <rect x="5" y="11" width="14" height="9" rx="2.500"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/> @break
        @case('logout') <path d="M14 4H6v16h8M10 12h10M17 8.500l3.500 3.500-3.500 3.500"/> @break
        @case('home') <path d="M4 11 12 4l8 7M6 10v10h12V10"/> @break
        @case('list') <path d="M9 7h11M9 12h11M9 17h11M4.500 7h.01M4.500 12h.01M4.500 17h.01"/> @break
        @case('calendar') <rect x="4" y="5.500" width="16" height="14.500" rx="3"/><path d="M4 10h16M8.500 3.500v4M15.500 3.500v4"/> @break
        @case('bank') <path d="M4 9.500 12 4l8 5.500H4ZM6.500 10v7M12 10v7M17.500 10v7M4 20h16"/> @break
        @case('bag') <path d="M6 8h12l1 12H5L6 8ZM9 10V7a3 3 0 0 1 6 0v3"/> @break
        @case('coin') <circle cx="12" cy="12" r="8.500"/><path d="M14.500 9.500c-.5-.9-1.4-1.3-2.5-1.3-1.4 0-2.4.7-2.4 1.8 0 2.600 5.100 1.300 5.100 4 0 1.100-1.100 1.900-2.600 1.900-1.200 0-2.200-.5-2.700-1.4M12 6.500v1.700M12 15.900v1.600"/> @break
    @endswitch
</svg>
