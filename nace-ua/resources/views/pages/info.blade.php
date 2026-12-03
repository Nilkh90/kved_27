@extends('layouts.app')

@php
    $title = 'КВЕД і NACE 2.1-UA: питання та відповіді про перехід з 2027 року';
    $description = 'Коли діє NACE 2.1-UA, чи чинний КВЕД-2010 у 2027 році, як змінити коди в ЄДР і що означають типи відповідності 1:1, 1:n, n:m — за роз\'ясненнями Держстату.';
@endphp

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => collect($faqs)->map(fn ($f) => [
        '@type' => 'Question',
        'name' => $f['q'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
    ])->values()->all(),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    @include('partials.breadcrumbs', ['breadcrumbs' => [['title' => 'Питання та відповіді', 'route' => route('info'), 'active' => true]], 'accent' => 'text-slate-700'])

    <div class="mb-12">
        <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-4 tracking-tight">
            Питання та відповіді про <span class="text-(--color-primary)">КВЕД і NACE 2.1-UA</span>
        </h1>
        <p class="text-lg text-(--color-text-muted) max-w-2xl leading-relaxed">
            Відповіді звірені з наказами Держстату та його офіційними роз'ясненнями. Актуально на 3 грудня 2026 року.
        </p>
    </div>

    <div class="space-y-4 mb-16" x-data="{ active: 0 }">
        @foreach($faqs as $index => $faq)
            <div class="group border border-(--color-border) rounded-2xl overflow-hidden transition-all duration-300 bg-white"
                 :class="active === {{ $index }} ? 'shadow-xl ring-1 ring-(--color-primary)/10' : 'hover:border-(--color-primary)/30 shadow-sm'">
                <h2>
                    <button type="button"
                        @click="active = (active === {{ $index }} ? null : {{ $index }})"
                        :aria-expanded="(active === {{ $index }}).toString()"
                        aria-controls="faq-{{ $index }}"
                        class="w-full flex items-start gap-4 p-5 md:p-6 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-(--color-primary)">
                        <span class="flex-grow text-base md:text-lg font-bold text-slate-800 pr-4 transition-colors group-hover:text-(--color-primary) pt-0.5">
                            {{ $faq['q'] }}
                        </span>
                        <span class="flex-shrink-0 w-6 h-6 mt-1 rounded-full flex items-center justify-center transition-all duration-300 bg-slate-100 text-slate-500"
                              :class="active === {{ $index }} ? 'rotate-180 bg-(--color-primary) text-white' : ''" aria-hidden="true">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </span>
                    </button>
                </h2>

                {{-- Відповідь присутня в HTML (для пошуковиків), Alpine лише ховає/показує --}}
                <div id="faq-{{ $index }}" x-show="active === {{ $index }}" x-collapse @if($index !== 0) style="display:none" @endif>
                    <div class="px-6 pb-6 border-t border-slate-50 pt-4 bg-slate-50/50 text-(--color-text-muted) leading-relaxed">
                        {!! nl2br(e($faq['a'])) !!}
                        @isset($faq['link'])
                            <p class="mt-3">
                                <a href="{{ $faq['link'][0] }}" target="_blank" rel="noopener" class="font-semibold text-(--color-primary) hover:underline">{{ $faq['link'][1] }} →</a>
                            </p>
                        @endisset
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="bg-gradient-to-br from-(--color-primary-light) to-white border border-(--color-primary)/10 rounded-3xl p-8 mb-12 flex flex-col md:flex-row items-center justify-between gap-8">
        <div class="max-w-md text-center md:text-left">
            <h2 class="text-xl font-bold text-slate-900 mb-2">Офіційний текст класифікації</h2>
            <p class="text-sm text-(--color-text-muted)">
                Наказ Держстату від 28.10.2025 № 191 «Класифікація видів економічної діяльності (NACE 2.1-UA)» та зміни до неї.
            </p>
        </div>
        <a href="https://stat.gov.ua/uk/page-contents/klasyfikatsiya-vydiv-ekonomichnoyi-diyalnosti-nace-21-ua"
           target="_blank" rel="noopener"
           class="inline-flex items-center gap-2 px-6 py-3 bg-(--color-primary) text-white font-bold rounded-2xl hover:scale-105 transition-transform active:scale-95 shadow-lg shadow-(--color-primary)/20 flex-shrink-0">
            Відкрити на сайті Держстату
        </a>
    </div>
</div>

<x-partner-services class="pt-0 pb-16" />
@endsection
