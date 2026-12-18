@extends('layouts.app')

@php
    $title = 'Нові КВЕД 2027 (NACE 2.1-UA): пошук коду і таблиця відповідності';
    $description = 'Знайдіть новий код NACE 2.1-UA за своїм КВЕД-2010. Офіційна таблиця відповідності Держстату (редакція 24.11.2026), описи кодів і що робити ФОП та ТОВ.';
@endphp

@section('content')
{{-- HERO --}}
<section class="relative overflow-hidden py-16 sm:py-24" style="background: linear-gradient(180deg, #EEF4FF 0%, #FFFFFF 100%)">
    <div class="absolute -top-10 -right-10 w-80 h-80 rounded-full opacity-30 pointer-events-none" style="background: radial-gradient(circle, #93C5FD 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
        <p class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-6" style="background:#FFFFFF; color:#1A5FBE; border:1px solid #BFDBFE">
            Дані Держстату · редакція 24.11.2026
        </p>
        <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight mb-6 leading-[1.1]" style="color:#0F1923">
            Нові КВЕД з 2027 року:<br>
            <span style="color:#1A5FBE">знайдіть свій код NACE&nbsp;2.1&#8209;UA</span>
        </h1>

        <p class="text-lg sm:text-xl mb-10 max-w-2xl mx-auto" style="color:#5A6A7F; line-height:1.7">
            Введіть код КВЕД-2010 або назву діяльності — побачите відповідний код нової класифікації
            і чи перекодують його автоматично.
        </p>

        <div class="max-w-2xl mx-auto mb-6 text-left">
            @livewire('search-bar')
        </div>

        <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm font-medium">
            <a href="{{ route('catalog.index', ['standard' => 'kved']) }}" class="hover:underline" style="color:#1A5FBE">Каталог КВЕД-2010</a>
            <a href="{{ route('catalog.index', ['standard' => 'nace']) }}" class="hover:underline" style="color:#059669">Каталог NACE 2.1-UA</a>
            <a href="{{ route('guide.table') }}" class="hover:underline" style="color:#1A5FBE">Таблиця відповідності</a>
            <a href="{{ route('guide.fop') }}" class="hover:underline" style="color:#1A5FBE">КВЕД для ФОП</a>
            <a href="{{ route('info') }}" class="hover:underline" style="color:#5A6A7F">Питання та відповіді</a>
        </div>
    </div>
</section>

{{-- ПОПУЛЯРНІ КОДИ --}}
@if (!empty($popular))
<section class="py-14" aria-labelledby="popular-heading">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h2 id="popular-heading" class="text-2xl font-bold tracking-tight mb-2" style="color:#0F1923">Популярні КВЕД для ФОП</h2>
        <p class="mb-8" style="color:#5A6A7F">Перевірте, на який код NACE 2.1-UA переходить ваш вид діяльності.</p>
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($popular as $p)
                <li>
                    <a href="{{ \App\Support\CatalogUrl::for('kved', $p['code']) }}" class="group flex h-full items-start gap-4 rounded-2xl border bg-white p-4 transition-all hover:border-blue-300 hover:shadow-md" style="border-color:#E2E8F2">
                        <span class="flex-shrink-0 rounded-lg px-2.5 py-1 font-mono text-sm font-bold" style="background:#EEF4FF; color:#1A5FBE">{{ $p['code'] }}</span>
                        <span class="text-sm font-medium leading-snug group-hover:text-blue-700" style="color:#0F1923">{{ $p['title'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
        <p class="mt-6 text-sm"><a href="{{ route('guide.fop') }}" class="font-semibold underline hover:no-underline" style="color:#1A5FBE">Усі популярні КВЕД для ФОП і групи єдиного податку →</a></p>
    </div>
</section>
@endif

{{-- КЛЮЧОВІ ФАКТИ --}}
<x-value-proposition style="background:#F8F9FC; border-top:1px solid #E2E8F2; border-bottom:1px solid #E2E8F2" />

{{-- ПОСЛУГИ ПАРТНЕРА --}}
<x-partner-services />

{{-- CTA --}}
<x-cta-section />
@endsection
