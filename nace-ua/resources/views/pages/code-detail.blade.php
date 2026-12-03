@extends('layouts.app')

@php
    $isNace = $standard === 'nace';
    $mappings = $mappings ?? [];
    $isAutomatic = $isAutomatic ?? false;
    $codeTitle = trim(preg_replace('/\s+/', ' ', $code->title));
    $prefix = $isNace ? 'NACE 2.1-UA' : 'КВЕД';
    $mappedCodes = implode(', ', array_slice(array_column($mappings, 'code'), 0, 4));

    if ($isNace) {
        $title = mb_strlen($codeTitle) > 70 ? "Код {$code->code} NACE 2.1-UA: {$codeTitle}" : "Код {$code->code} NACE 2.1-UA: {$codeTitle} — відповідник КВЕД-2010";
        $description = \Illuminate\Support\Str::limit("Код {$code->code} NACE 2.1-UA «{$codeTitle}»: що включає, що не включає"
            . ($mappedCodes ? " і з яких кодів КВЕД-2010 переходить ({$mappedCodes})" : '')
            . '. Нова класифікація діє з 01.01.2027.', 158, '…');
    } else {
        $title = mb_strlen($codeTitle) > 70 ? "КВЕД {$code->code}: {$codeTitle}" : "КВЕД {$code->code}: {$codeTitle} — новий код NACE 2.1-UA";
        $description = \Illuminate\Support\Str::limit("КВЕД {$code->code} «{$codeTitle}»: що включає та не включає"
            . ($mappedCodes ? ". Новий код за NACE 2.1-UA з 2027 року: {$mappedCodes}" : '')
            . ($mappings ? ($isAutomatic ? ' (автоматичне перекодування).' : ' (потрібно обрати код).') : '.'), 158, '…');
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
            <span class="block text-4xl font-mono font-extrabold tracking-tight mb-2">{{ $prefix }} {{ $code->code }}</span>
            <span class="block text-xl font-semibold leading-snug" style="color:#334155">{{ $codeTitle }}</span>
        </h1>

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
                Назва класу — офіційна (наказ Держстату від 28.10.2025 № 191 зі змінами). Пояснення «включає / не включає» — довідковий переклад пояснювальних приміток Євростату до NACE Rev. 2.1.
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
