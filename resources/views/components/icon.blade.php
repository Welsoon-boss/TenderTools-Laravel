@props(['name'])
@php
    $paths = [
        'calculator' => 'M6 2h12q2 0 2 2v16q0 2-2 2H6q-2 0-2-2V4q0-2 2-2Z M8 6h8v3H8z M8 13h.1 M12 13h.1 M16 13h.1 M8 17h.1 M12 17h.1 M16 17h.1',
        'calendar' => 'M5 5h14q2 0 2 2v12q0 2-2 2H5q-2 0-2-2V7q0-2 2-2Z M7 3v4 M17 3v4 M3 10h18 M8 14h.1 M12 14h.1 M16 14h.1 M8 17.5h.1 M12 17.5h.1',
        'reset' => 'M3 5v6h6 M3 11a9 9 0 1 1 2.5 7',
        'trend' => 'm2 18 7-7 4 4 9-10 M15 5h7v7',
        'info' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z M12 11v5m0-9v.3',
        'plus' => 'M5 12h14 M12 5v14',
        'tasks' => 'M9 5H6q-2 0-2 2v13q0 2 2 2h12q2 0 2-2V7q0-2-2-2h-3 M9 3h6v4H9Z M8 12h8 M8 16h6',
        'new' => 'M5 3h9l5 5v13H5Z M14 3v6h5 M9 15h6 M12 12v6',
        'clock' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z M12 6v6l4 2',
        'check' => 'M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0Z M7.5 12l3 3 6-6',
        'warning' => 'M10.3 4a2 2 0 0 1 3.4 0l8 14a2 2 0 0 1-1.7 3H4a2 2 0 0 1-1.7-3Z M12 9v4m0 4v.1',
        'search' => 'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 0 1 15 0Z M16 16l5 5',
        'sort' => 'M6 20V4m-4 4 4-4 4 4 M13 6h9 M13 12h6 M13 18h3',
        'edit' => 'm4 16 13-13 4 4-13 13-5 1Z M14 6l4 4',
        'trash' => 'M3 6h18 M9 6V3h6v3 M5 6l1 15h12l1-15 M10 10v7m4-7v7',
        'database' => 'M3 6a9 3 0 1 0 18 0 9 3 0 1 0-18 0 M3 6v12a9 3 0 0 0 18 0V6 M3 12a9 3 0 0 0 18 0',
        'close' => 'M6 6l12 12M6 18 18 6',
    ];
@endphp
<svg {{ $attributes->class('icon') }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $paths[$name] }}"/>
</svg>
