@props(['series', 'labels', 'everyPoint' => true, 'labelEvery' => 1])

@php
    $values = collect($series)->flatMap(fn ($s) => $s['values'])->filter(fn ($v) => $v !== null);
    $min = min(0, (int) $values->min());
    $max = max((int) $values->max(), $min + 100);
    $total = count($labels);

    $x = fn (int $i) => $total === 1 ? 100 : round($i / ($total - 1) * 100, 3);
    $y = fn (int $v) => round(10 + (1 - ($v - $min) / ($max - $min)) * 82, 3);

    // Ponta de cada linha, afastando os rótulos que ficariam um sobre o outro.
    $ends = collect($series)->map(function ($s) use ($x, $y) {
        $last = collect($s['values'])->filter(fn ($v) => $v !== null)->keys()->last();

        return $last === null ? null : [
            'name' => $s['name'], 'color' => $s['color'], 'value' => $s['values'][$last],
            'x' => $x($last), 'y' => $y($s['values'][$last]), 'labelY' => $y($s['values'][$last]),
        ];
    })->filter()->sortBy('y')->values()->all();

    for ($i = 1; $i < count($ends); $i++) {
        $ends[$i]['labelY'] = max($ends[$i]['labelY'], $ends[$i - 1]['labelY'] + 15);
    }
@endphp

<figure>
    <div class="relative mr-28 h-48">
        <svg class="absolute inset-0 size-full overflow-visible" viewBox="0 0 100 100" preserveAspectRatio="none" aria-hidden="true">
            <line x1="0" x2="100" y1="{{ $y(0) }}" y2="{{ $y(0) }}" stroke="#d9dcd4" stroke-width="1" vector-effect="non-scaling-stroke" />
            @foreach ($series as $s)
                <polyline fill="none" stroke="{{ $s['color'] }}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke"
                          points="@foreach ($s['values'] as $i => $v)@if ($v !== null){{ $x($i) }},{{ $y($v) }} @endif @endforeach" />
            @endforeach
        </svg>

        @if ($everyPoint)
            @foreach ($series as $s)
                @foreach ($s['values'] as $i => $v)
                    @if ($v !== null)
                        <span class="absolute size-2.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 bg-white"
                              style="left: {{ $x($i) }}%; top: {{ $y($v) }}%; border-color: {{ $s['color'] }}"
                              title="{{ $s['name'] }}, {{ $labels[$i] }}: {{ \App\Support\Money::format($v) }}"></span>
                    @endif
                @endforeach
            @endforeach
        @endif

        @foreach ($ends as $end)
            <span class="absolute size-3 -translate-x-1/2 -translate-y-1/2 rounded-full ring-4 ring-white"
                  style="left: {{ $end['x'] }}%; top: {{ $end['y'] }}%; background: {{ $end['color'] }}"></span>
            <span class="money absolute ml-3 -translate-y-1/2 whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold text-white tabular-nums"
                  style="left: {{ $end['x'] }}%; top: {{ $end['labelY'] }}%; background: {{ $end['color'] }}">{{ \App\Support\Money::format($end['value']) }}</span>
        @endforeach
    </div>

    <div class="relative mr-28 mt-2 h-4 text-xs text-muted" aria-hidden="true">
        @foreach ($labels as $i => $label)
            @if ($i % $labelEvery === 0)
                <span class="absolute -translate-x-1/2 whitespace-nowrap" style="left: {{ $x($i) }}%">{{ $label }}</span>
            @endif
        @endforeach
    </div>

    <figcaption class="mt-3 flex flex-wrap gap-4 text-sm text-muted">
        @foreach ($ends as $end)
            <span class="flex items-center gap-2">
                <span class="size-2.5 rounded-full" style="background: {{ $end['color'] }}"></span>{{ $end['name'] }}
                <span class="sr-only money">{{ \App\Support\Money::format($end['value']) }}</span>
            </span>
        @endforeach
    </figcaption>
</figure>
