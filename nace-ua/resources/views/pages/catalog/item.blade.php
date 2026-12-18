@extends('layouts.app')

@php
    $isNace = $standard === 'nace';
    $displayName = $isNace ? 'NACE 2.1-UA' : 'КВЕД-2010';
    $levelName = ['section' => 'Секція', 'division' => 'Розділ', 'group' => 'Група'][$level] ?? '';
    $childForms = ['division' => ['розділ', 'розділи', 'розділів'], 'group' => ['група', 'групи', 'груп'], 'class' => ['клас', 'класи', 'класів']][$childLevel] ?? ['елемент', 'елементи', 'елементів'];
    $childName = \App\Support\Plural::uk($children->count(), $childForms);
    $childHeading = ['division' => 'Розділи', 'group' => 'Групи', 'class' => 'Класи'][$childLevel] ?? '';
    $ofLevel = ['section' => 'секції', 'division' => 'розділу', 'group' => 'групи'][$level] ?? '';
    $itemTitle = trim(preg_replace('/\s+/', ' ', $item->title));
    $title = ($isNace ? 'Нові КВЕД' : 'КВЕД') . ' ' . ($level === 'section' ? 'секція ' : '') . $item->code . ': ' . $itemTitle . ' — ' . ($isNace ? 'коди NACE 2.1-UA з 2027' : 'список кодів');
    $description = \Illuminate\Support\Str::limit($displayName . ', ' . mb_strtolower($levelName) . ' ' . $item->code . ': ' . $children->count() . ' ' . $childName . ' з описами та відповідністю ' . ($isNace ? 'КВЕД-2010' : 'NACE 2.1-UA') . '. ' . $itemTitle . '.', 158, '…');
@endphp

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? [], 'accent' => $isNace ? 'text-emerald-600' : 'text-blue-600'])

    <div class="mb-8">
        <div class="bg-white rounded-3xl border p-6 sm:p-8 shadow-sm" style="border-color:#E2E8F2">
            <span class="inline-block text-xs font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-4 {{ $isNace ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                {{ $levelName }} · {{ $displayName }}
            </span>

            <div class="flex flex-col md:flex-row md:items-start justify-between gap-6">
                <div class="max-w-4xl">
                    <h1 class="text-3xl md:text-4xl font-bold mb-6" style="color:#0F1923">
                        <span class="font-mono {{ $isNace ? 'text-emerald-600' : 'text-blue-600' }}">{{ $item->code }}</span> — {{ $itemTitle }}
                    </h1>

                    @if($item->description)
                        <div class="mt-4 text-lg leading-relaxed text-slate-600 border-l-4 {{ $isNace ? 'border-emerald-500' : 'border-blue-500' }} pl-6 py-2 bg-slate-50 rounded-r-2xl rich-text">
                            {!! \App\Support\CodeLinks::canonicalize($item->description, $standard) !!}
                        </div>
                    @endif

                    <x-includes-excludes
                        class="mt-8"
                        :standard="$standard"
                        :includes="$item->includes ?? []"
                        :includes-also="$item->includes_also ?? []"
                        :excludes="$item->excludes ?? []"
                    />
                </div>

                <div class="hidden md:block flex-shrink-0">
                    <a href="{{ route('catalog.index', ['standard' => $standard]) }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-semibold border transition-all hover:bg-slate-50" style="border-color:#E2E8F2; color:#5A6A7F">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                        Весь каталог
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Дочірні елементи --}}
    <section aria-labelledby="children-heading">
        <div class="mb-6 flex items-center justify-between gap-4">
            <h2 id="children-heading" class="text-xl font-bold" style="color:#0F1923">
                {{ $childHeading }} {{ $ofLevel }} {{ $item->code }}
            </h2>
            <span class="text-sm font-medium px-4 py-1.5 rounded-full bg-slate-100 text-slate-600 flex-shrink-0">
                {{ $children->count() }} {{ $childName }}
            </span>
        </div>

        <ul class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse($children as $child)
                <li>
                    <a href="{{ \App\Support\CatalogUrl::for($standard, $child->code) }}"
                       class="group block h-full p-6 rounded-2xl border transition-all hover:shadow-lg {{ $isNace ? 'hover:border-emerald-300' : 'hover:border-blue-300' }}"
                       style="background:#FFFFFF; border-color:#E2E8F2">
                        <div class="flex items-start gap-5">
                            <div class="flex-shrink-0 min-w-14 h-14 px-2 rounded-2xl flex items-center justify-center font-mono font-bold text-lg transition-all {{ $isNace ? 'group-hover:bg-emerald-600' : 'group-hover:bg-blue-600' }} group-hover:text-white shadow-sm"
                                 style="{{ $isNace ? 'background:#F0FDF4; color:#059669' : 'background:#F0F7FF; color:#1A5FBE' }}">
                                {{ $child->code }}
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-lg font-bold mb-2 {{ $isNace ? 'group-hover:text-emerald-700' : 'group-hover:text-blue-700' }} transition-colors leading-snug" style="color:#0F1923">
                                    {{ $child->title }}
                                </h3>
                                @if($child->description)
                                    <p class="text-sm line-clamp-2 text-slate-500 leading-relaxed mb-3">
                                        {{ \Illuminate\Support\Str::limit(strip_tags($child->description), 130) }}
                                    </p>
                                @endif
                                @if($child->level === 'CLASS')
                                    <button type="button" aria-label="Додати {{ $child->code }} до списку" @click.prevent="add('{{ $child->code }}', '{{ addslashes(trim(preg_replace('/\s+/', ' ', $child->title))) }}')"
                                            class="mt-1 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 text-slate-600 hover:bg-emerald-500 hover:text-white hover:border-emerald-500 transition-colors shadow-sm"
                                            :class="items && items.find(i => i.code === '{{ $child->code }}') ? 'bg-emerald-50 border-emerald-200 text-emerald-700' : ''">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                        Додати до списку
                                    </button>
                                @endif
                            </div>
                            <svg class="w-5 h-5 flex-shrink-0 self-center transition-transform group-hover:translate-x-1" style="color:#64748B" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </div>
                    </a>
                </li>
            @empty
                <li class="col-span-full text-center py-16 px-6 rounded-3xl border-2 border-dashed border-slate-200 bg-slate-50/50">
                    <p class="text-slate-400 font-medium">Дані відсутні для цього рівня.</p>
                </li>
            @endforelse
        </ul>
    </section>
</div>

<x-partner-services class="pt-4 pb-16" />
@endsection
