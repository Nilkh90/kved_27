@extends('layouts.app')

@php
    $isNace = $standard === 'nace';
    $mappings = $mappings ?? [];
    $isAutomatic = $isAutomatic ?? false;
    $codeTitle = trim(preg_replace('/\s+/', ' ', $code->title));
    $prefix = $isNace ? 'NACE 2.1-UA' : 'КВЕД';
    $mc = count($mappings);
    $mappedCodes = implode(', ', array_slice(array_column($mappings, 'code'), 0, 3));

    $len = mb_strlen($codeTitle);
    $hasFop = ! $isNace && \App\Support\FopGuide::hasDetails($code->code);
    $twin = $twin ?? null;

    if ($isNace) {
        // «квед 71.12» шукають і для нових кодів: у title — «Новий КВЕД», щоб відрізнити від сторінки КВЕД-2010
        $title = "Новий КВЕД {$code->code} (NACE 2.1-UA): {$codeTitle}" . ($len <= 40 ? ' — що включає' : '');
        $description = \Illuminate\Support\Str::limit("Новий КВЕД {$code->code} за NACE 2.1-UA (діє з 01.01.2027): що включає і не включає"
            . ($mc > 3 ? ", у нього переходять {$mc} кодів КВЕД-2010" : ($mappedCodes ? ", з яких кодів КВЕД-2010 переходить — {$mappedCodes}" : ''))
            . ". {$codeTitle}.", 158, '…');
    } else {
        $title = "КВЕД {$code->code}: {$codeTitle}" . ($len <= 40 ? ' — що включає, новий код 2027' : ($len <= 62 ? ' — що включає' : ''));
        $description = \Illuminate\Support\Str::limit("КВЕД {$code->code}: що включає і не включає"
            . ($hasFop ? ', яка група єдиного податку підходить ФОП' : '')
            . ($mc > 3 ? ", новий код з 2027 року — один із {$mc} кодів NACE 2.1-UA" : ($mappedCodes ? ", новий код з 2027 року — {$mappedCodes}" . ($isAutomatic ? ' (автоматично)' : '') : ''))
            . ". {$codeTitle}.", 158, '…');
    }

    $partnerHeading = $isNace
        ? "Додати код {$code->code} до свого ФОП або ТОВ?"
        : ($isAutomatic ? "Додати КВЕД {$code->code} до свого ФОП?" : 'Потрібно обрати новий код і внести зміни до ЄДР?');
    $partnerLead = $isAutomatic || $isNace
        ? 'Юристи «ЮрКоммерс» підберуть види діяльності та внесуть зміни до ЄДР і реєстру платників єдиного податку.'
        : 'Юристи «ЮрКоммерс» допоможуть обрати правильний код NACE 2.1-UA за фактичною діяльністю та подадуть зміни до ЄДР.';
@endphp

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">

    @include('partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? [], 'accent' => $isNace ? 'text-emerald-600' : 'text-blue-600'])

    {{-- Code Header --}}
    <article class="rounded-3xl border p-6 sm:p-8 mb-6 shadow-sm" style="background:#FFFFFF; border-color:#E2E8F2">
        <span class="inline-block text-xs font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-4 {{ $isNace ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
            {{ $isNace ? 'NACE 2.1-UA · діє з 01.01.2027' : 'КВЕД-2010 · ДК 009:2010' }}
        </span>

        <h1 class="mb-6" style="color:#0F1923">
            <span class="block text-4xl font-mono font-extrabold tracking-tight mb-2">{{ $isNace ? 'Новий КВЕД' : 'КВЕД' }} {{ $code->code }}</span>
            <span class="block text-xl font-semibold leading-snug" style="color:#334155">{{ $codeTitle }}</span>
        </h1>

        @if ($twin)
            <p class="mb-6 flex items-start gap-2 rounded-2xl px-4 py-3 text-sm" style="background:#FFFBEB; color:#92400E; border:1px solid #FDE68A">
                <svg class="mt-0.5 h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                <span>
                    @if ($isNace)
                        Не плутайте з чинним кодом: у КВЕД-2010 номер {{ $code->code }} означає іншу діяльність —
                        <a href="{{ \App\Support\CatalogUrl::for('kved', $twin->code) }}" class="font-semibold underline hover:no-underline">«{{ trim($twin->title) }}»</a>.
                    @else
                        З 2027 року номер {{ $code->code }} у NACE 2.1-UA означатиме іншу діяльність —
                        <a href="{{ \App\Support\CatalogUrl::for('nace', $twin->code) }}" class="font-semibold underline hover:no-underline">«{{ trim($twin->title) }}»</a>.
                        Новий код для вашої діяльності — у блоці відповідності нижче.
                    @endif
                </span>
            </p>
        @endif

        @if (!empty($code->description))
            <div class="text-base leading-relaxed text-slate-600 border-l-4 {{ $isNace ? 'border-emerald-500' : 'border-blue-500' }} pl-5 py-2 bg-slate-50 rounded-r-2xl rich-text">
                {!! \App\Support\CodeLinks::canonicalize($code->description, $standard) !!}
            </div>
        @endif

        <x-includes-excludes
            class="mt-8"
            :standard="$standard"
            :includes="$code->includes ?? []"
            :includes-also="$code->includes_also ?? []"
            :excludes="$code->excludes ?? []"
        />

        @if ($isNace && (!empty($code->description) || !empty($code->includes) || !empty($code->excludes)))
            <p class="mt-6 text-xs" style="color:#64748B">
                Назва класу — офіційна (наказ Держстату від 28.10.2025 № 191 зі змінами). Офіційних пояснень до NACE 2.1-UA Держстат ще не оприлюднив, тому «включає / не включає» — довідковий переклад пояснювальних приміток Євростату до NACE Rev. 2.1 (видання 2026 р.). Для реєстрації орієнтуйтеся на назву коду й таблицю відповідності.
            </p>
        @endif

        <div class="flex flex-wrap items-center gap-3 mt-6 pt-6 border-t" style="border-color:#E2E8F2">
            <button type="button" @click="add('{{ $code->code }}', '{{ addslashes($codeTitle) }}')"
                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-sm font-bold text-white transition-all shadow-sm hover:shadow-md hover:-translate-y-0.5"
                    style="background-color: var(--color-primary)">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                Додати до списку
            </button>
        </div>
    </article>

    {{-- Відповідність КВЕД ↔ NACE --}}
    <x-transition-panel :standard="$standard" :code="$code" :mappings="$mappings" :is-automatic="$isAutomatic" class="mb-6" />

    {{-- КВЕД для ФОП: групи єдиного податку (лише для найпопулярніших кодів) --}}
    @if ($hasFop)
        <x-fop-block :code="$code" class="mb-6" />
    @endif

    {{-- Послуги партнера --}}
    <x-partner-services variant="inline" :heading="$partnerHeading" :lead="$partnerLead" highlight="kved" class="mb-6" />

    {{-- Navigation Links --}}
    <div class="mt-8 pt-6 border-t flex items-center justify-between gap-4" style="border-color:#E2E8F2">
        <a href="{{ route('catalog.index', ['standard' => $standard]) }}" class="inline-flex items-center gap-2 text-sm font-medium hover:underline" style="color:#5A6A7F">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Каталог {{ $isNace ? 'NACE 2.1-UA' : 'КВЕД-2010' }}
        </a>
        <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold px-4 py-2 rounded-xl text-white transition-all hover:opacity-90" style="background-color: var(--color-primary)">
            Новий пошук
        </a>
    </div>
</div>
@endsection
