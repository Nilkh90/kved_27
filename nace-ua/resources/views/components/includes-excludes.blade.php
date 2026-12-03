@props([
    'includes' => [],
    'excludes' => [],
    'includesAlso' => [],
    'standard' => 'kved',
])

@php
    $toList = fn ($v) => is_string($v) ? array_filter(preg_split('/\r\n|\r|\n/', $v)) : array_filter((array) $v);
    $includesList = $toList($includes);
    $excludesList = $toList($excludes);
    $includesAlsoList = $toList($includesAlso);
    $link = fn ($s) => \App\Support\CodeLinks::canonicalize($s, $standard);
@endphp

@if (count($includesList) || count($excludesList) || count($includesAlsoList))
<div {{ $attributes->merge(['class' => 'grid gap-6 md:grid-cols-2']) }}>
    <div>
        <h2 class="text-sm font-semibold text-emerald-700 uppercase tracking-wide mb-2">Включає</h2>

        @if (count($includesList))
            <ul class="space-y-1.5 text-sm text-slate-800 rich-text">
                @foreach ($includesList as $item)
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-emerald-500" aria-hidden="true"></span>
                        <span>{!! $link($item) !!}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-slate-500">Немає спеціальних включень.</p>
        @endif

        @if (count($includesAlsoList))
            <div class="mt-6">
                <h3 class="text-sm font-semibold text-emerald-600 uppercase tracking-wide mb-2 opacity-80">Також включає</h3>
                <ul class="space-y-1.5 text-sm text-slate-800 rich-text">
                    @foreach ($includesAlsoList as $item)
                        <li class="flex gap-2">
                            <span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full border border-emerald-500 bg-transparent" aria-hidden="true"></span>
                            <span>{!! $link($item) !!}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div>
        <h2 class="text-sm font-semibold text-rose-700 uppercase tracking-wide mb-2">Не включає</h2>

        @if (count($excludesList))
            <ul class="space-y-1.5 text-sm text-slate-800 rich-text">
                @foreach ($excludesList as $item)
                    <li class="flex gap-2">
                        <span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full bg-rose-500" aria-hidden="true"></span>
                        <span>{!! $link($item) !!}</span>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="text-sm text-slate-500">Немає спеціальних виключень.</p>
        @endif
    </div>
</div>
@endif
