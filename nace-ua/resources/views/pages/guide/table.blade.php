@extends('layouts.app')

@php
    $title = 'Таблиця відповідності КВЕД-2010 і NACE 2.1-UA: нові коди з 2027 року';
    $description = "Офіційна таблиця відповідності КВЕД-2010 → NACE 2.1-UA (Держстат, ред. {$edition}): новий код для кожного з {$kvedCount} класів, тип переходу, пошук, CSV.";
    $manual = $kvedCount - $autoCount;
    $typeInfo = [
        '1:1' => ['Один до одного', 'Код переходить в один новий код без зміни змісту.', '#15803D', '#DCFCE7'],
        'n:1' => ['Кілька → один', 'Кілька старих кодів об\'єднано в один новий.', '#0369A1', '#E0F2FE'],
        '1:n' => ['Розподіл', 'Діяльність старого коду розподілено між кількома новими.', '#B45309', '#FEF3C7'],
        'n:m' => ['Частковий перерозподіл', 'Частина діяльності переходить до інших кодів.', '#B45309', '#FEF3C7'],
    ];
    $faqs = [
        ['Чи потрібно змінювати КВЕД на NACE 2.1-UA з 1 січня 2027 року?', 'Одномоментного переходу немає. За роз\'ясненнями Держстату, протягом 2027 року в ЄДР використовуються обидві класифікації, а коди NACE 2.1-UA вносяться до ЄДР за заявою. КВЕД-2010 діє протягом 2027 року; за потреби строк можуть подовжити до кінця 2028 року.'],
        ['Що означає «автоматичне перекодування»?', "Для кодів із відповідністю 1:1 та n:1 Держстат перекодує види діяльності у своєму статистичному реєстрі (SBR) без участі підприємця. Таких класів КВЕД-2010 — {$autoCount} з {$kvedCount}. На записи в ЄДР це не поширюється."],
        ['Що робити, якщо мій код переходить у кілька нових?', 'Для відповідностей 1:n і n:m новий код обирають за фактичним видом діяльності. Відкрийте сторінку свого коду: там наведено пояснення Держстату, яка саме діяльність куди переходить.'],
        ['Звідки дані?', "З перехідних таблиць Держстату на сторінці «Впровадження NACE 2.1-UA», редакція від {$edition}. Назви кодів NACE 2.1-UA — за наказом Держстату від 28.10.2025 № 191 зі змінами (наказ від 08.10.2026 № 246)."],
    ];
@endphp

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'Dataset',
            'name' => 'Таблиця відповідності КВЕД-2010 і NACE 2.1-UA',
            'description' => "Перехідна таблиця між класифікаціями видів економічної діяльності КВЕД-2010 (ДК 009:2010) і NACE 2.1-UA, що діє з 1 січня 2027 року: {$rowCount} рядків для {$kvedCount} класів КВЕД-2010 з типом відповідності (1:1, n:1, 1:n, n:m). Джерело — Держстат, редакція {$edition}.",
            'url' => route('guide.table'),
            'inLanguage' => 'uk',
            'keywords' => ['КВЕД-2010', 'NACE 2.1-UA', 'таблиця відповідності', 'КВЕД 2027'],
            'isBasedOn' => 'https://stat.gov.ua/uk/pages/vprovadzhennya-nace-21-ua',
            'creator' => ['@type' => 'GovernmentOrganization', 'name' => 'Державна служба статистики України', 'url' => 'https://stat.gov.ua'],
            'publisher' => ['@id' => url('/') . '#organization'],
            'dateModified' => '2026-11-24',
            'isAccessibleForFree' => true,
            'distribution' => [[
                '@type' => 'DataDownload',
                'encodingFormat' => 'text/csv',
                'contentUrl' => route('guide.table.csv'),
            ]],
        ],
        [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
        ],
    ],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.breadcrumbs', ['breadcrumbs' => [['title' => 'Таблиця відповідності', 'route' => route('guide.table'), 'active' => true, 'mono' => false]]])

    <header class="mb-10 max-w-4xl">
        <p class="inline-block text-xs font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-4 bg-emerald-100 text-emerald-800">Держстат · редакція {{ $edition }}</p>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-4" style="color:#0F1923">Таблиця відповідності КВЕД-2010 і NACE 2.1-UA</h1>
        <p class="text-lg leading-relaxed" style="color:#5A6A7F">
            Для кожного з {{ $kvedCount }} класів КВЕД-2010 — новий код NACE 2.1-UA, який діє з 1 січня 2027 року, і тип переходу.
            Знайдіть свій код у пошуку або завантажте всю таблицю.
        </p>
    </header>

    {{-- Цифри --}}
    <dl class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
            <dt class="text-sm" style="color:#5A6A7F">Класів КВЕД-2010</dt>
            <dd class="text-3xl font-extrabold mt-1" style="color:#0F1923">{{ $kvedCount }}</dd>
        </div>
        <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
            <dt class="text-sm" style="color:#5A6A7F">Перекодуються автоматично</dt>
            <dd class="text-3xl font-extrabold mt-1" style="color:#15803D">{{ $autoCount }}</dd>
        </div>
        <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
            <dt class="text-sm" style="color:#5A6A7F">Потребують вибору коду</dt>
            <dd class="text-3xl font-extrabold mt-1" style="color:#B45309">{{ $manual }}</dd>
        </div>
        <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
            <dt class="text-sm" style="color:#5A6A7F">Рядків у таблиці</dt>
            <dd class="text-3xl font-extrabold mt-1" style="color:#0F1923">{{ $rowCount }}</dd>
        </div>
    </dl>

    {{-- Як читати --}}
    <section class="mb-10 rounded-3xl border bg-white p-6 sm:p-8" style="border-color:#E2E8F2" aria-labelledby="types-heading">
        <h2 id="types-heading" class="text-xl font-bold mb-4" style="color:#0F1923">Як читати таблицю</h2>
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($typeInfo as $type => [$label, $text, $fg, $bg])
                <li class="flex gap-3">
                    <span class="flex-shrink-0 h-fit rounded-md px-2 py-0.5 text-xs font-bold font-mono" style="color:{{ $fg }}; background:{{ $bg }}">{{ $type }}</span>
                    <span class="text-sm" style="color:#334155"><strong>{{ $label }}.</strong> {{ $text }} Рядків: {{ $typeCounts[$type] ?? 0 }}.</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-sm" style="color:#5A6A7F">
            Для 1:1 і n:1 Держстат перекодує вид діяльності у своєму реєстрі автоматично. Для 1:n і n:m новий код потрібно обрати за фактичною діяльністю — пояснення Держстату є на сторінці кожного коду.
        </p>
        <div class="mt-5 flex flex-wrap gap-3">
            <a href="{{ route('guide.table.csv') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold text-white" style="background-color: var(--color-primary)" download>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Завантажити CSV (Excel)
            </a>
            <a href="https://stat.gov.ua/uk/pages/vprovadzhennya-nace-21-ua" target="_blank" rel="noopener nofollow" class="inline-flex items-center px-5 py-2.5 rounded-xl text-sm font-semibold border" style="border-color:#E2E8F2; color:#1A5FBE">Першоджерело — Держстат</a>
        </div>
    </section>

    {{-- Основні зміни (за документом Держстату «Опис основних змін між КВЕД-2010 та NACE 2.1-UA») --}}
    @php $nace = fn ($c) => \App\Support\CatalogUrl::for('nace', $c); $kv = fn ($c) => \App\Support\CatalogUrl::for('kved', $c); @endphp
    <section class="mb-10 rounded-3xl border bg-white p-6 sm:p-8" style="border-color:#E2E8F2" aria-labelledby="changes-heading">
        <h2 id="changes-heading" class="text-xl font-bold mb-2" style="color:#0F1923">Що змінилося в NACE 2.1-UA порівняно з КВЕД-2010</h2>
        <p class="text-sm mb-5" style="color:#5A6A7F">Секцій стало 22 замість 21, розділів — 87 замість 88, груп — 287 замість 272, класів — 651 замість 615.</p>
        <ul class="space-y-3 text-sm leading-relaxed" style="color:#334155">
            <li><strong>Секцію J поділено на дві.</strong> J — видавництво, мовлення, виробництво й розповсюдження контенту; K — електронні комунікації, програмування, консультування й обчислювальна інфраструктура. Усі наступні секції зсунулися на одну літеру: колишня K стала L, L — M і так далі до V.</li>
            <li><strong>Окремі класи для посередництва.</strong> Посередників тепер класифікують окремо в багатьох галузях, наприклад <a href="{{ $nace('47.91') }}" class="underline">47.91</a> і <a href="{{ $nace('47.92') }}" class="underline">47.92</a> (роздрібна торгівля), <a href="{{ $nace('52.31') }}" class="underline">52.31</a> (перевезення вантажів), <a href="{{ $nace('55.40') }}" class="underline">55.40</a> (тимчасове розміщення), <a href="{{ $nace('68.31') }}" class="underline">68.31</a> (нерухомість), <a href="{{ $nace('96.40') }}" class="underline">96.40</a> (індивідуальні послуги).</li>
            <li><strong>Інтернет-торгівля більше не має окремого коду.</strong> Групи 47.8 «з лотків і на ринках» та 47.9 «поза магазинами» КВЕД-2010 вилучено: продаж онлайн, на ринку чи в магазині класифікують за видом товару. Тому <a href="{{ $kv('47.91') }}" class="underline">КВЕД 47.91</a> розподіляється між десятками нових кодів.</li>
            <li><strong>Розділ 45 (автомобілі) скасовано.</strong> Оптова торгівля автомобілями перейшла до групи 46.7, роздрібна — до 47.8, а технічне обслуговування й ремонт — до розділу 95.</li>
            <li><strong>IT.</strong> <a href="{{ $kv('62.01') }}" class="underline">62.01</a> → <a href="{{ $nace('62.10') }}" class="underline">62.10</a>; <a href="{{ $kv('62.02') }}" class="underline">62.02</a> і 62.03 об'єднано в <a href="{{ $nace('62.20') }}" class="underline">62.20</a>; <a href="{{ $kv('62.09') }}" class="underline">62.09</a> → <a href="{{ $nace('62.90') }}" class="underline">62.90</a>; хмарна інфраструктура, оброблення даних і хостинг — новий клас <a href="{{ $nace('63.10') }}" class="underline">63.10</a>.</li>
            <li><strong>Будівництво.</strong> Організацію будівництва будівель (41.10) перенесено до групи 68.1; клас 43.29 поділено на <a href="{{ $nace('43.23') }}" class="underline">43.23</a> «Монтаж ізоляції» та <a href="{{ $nace('43.24') }}" class="underline">43.24</a>.</li>
            <li><strong>Інші помітні зміни:</strong> ресторани (56.10) поділено на <a href="{{ $nace('56.11') }}" class="underline">56.11</a> і <a href="{{ $nace('56.12') }}" class="underline">56.12</a>; меблі (31.01–31.09) об'єднано в <a href="{{ $nace('31.00') }}" class="underline">31.00</a>; з'явилися окремі класи для військової техніки (30.13, <a href="{{ $nace('30.32') }}" class="underline">30.32</a>, 33.18), зберігання електроенергії (35.16) і логістики (<a href="{{ $nace('52.25') }}" class="underline">52.25</a>).</li>
        </ul>
        <p class="mt-5 text-xs" style="color:#64748B">Джерело: Держстат, <a href="https://stat.gov.ua/sites/default/files/2026-10/opys_osnovnykh_zmin_do_nace_2_1.pdf" target="_blank" rel="noopener nofollow" class="underline">«Опис основних змін між КВЕД-2010 та NACE 2.1-UA»</a> (PDF).</p>
    </section>

    {{-- Фільтр --}}
    <div class="sticky top-16 z-10 -mx-4 px-4 py-3 mb-4 sm:mx-0 sm:px-0" style="background:var(--color-bg, #F8F9FC)">
        <div class="flex flex-col gap-3 sm:flex-row">
            <label class="flex-1">
                <span class="sr-only">Пошук у таблиці</span>
                <input id="map-filter" type="search" inputmode="search" autocomplete="off" placeholder="Код або назва: 62.01, програмування, ресторан…"
                       class="w-full rounded-xl border bg-white px-4 py-3 text-base" style="border-color:#CBD5E1">
            </label>
            <label>
                <span class="sr-only">Тип відповідності</span>
                <select id="map-type" class="w-full sm:w-auto rounded-xl border bg-white px-4 py-3 text-base" style="border-color:#CBD5E1">
                    <option value="">Усі типи</option>
                    @foreach ($typeInfo as $type => [$label])
                        <option value="{{ $type }}">{{ $type }} · {{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <p id="map-count" class="mt-2 text-sm" style="color:#5A6A7F" aria-live="polite"></p>
    </div>

    {{-- Таблиця за секціями КВЕД-2010: компактна розмітка (974 рядки), стилі — у <style> нижче --}}
    @php
        $path = fn ($std, $c) => parse_url(\App\Support\CatalogUrl::for($std, $c), PHP_URL_PATH);
        $tcls = ['1:1' => 'a', 'n:1' => 'b', '1:n' => 'c', 'n:m' => 'c'];
    @endphp
    @foreach ($sections as $sec => $s)
        <section class="map-section mb-8" aria-labelledby="sec-{{ $sec }}">
            <h2 id="sec-{{ $sec }}" class="text-lg font-bold mb-3" style="color:#0F1923">
                <a href="{{ \App\Support\CatalogUrl::for('kved', $sec) }}" class="hover:underline">Секція {{ $sec }}</a> — {{ $s['title'] }}
            </h2>
            <div class="overflow-x-auto rounded-2xl border bg-white" style="border-color:#E2E8F2">
                <table class="mt">
                    <thead><tr><th scope="col">КВЕД-2010</th><th scope="col">Назва</th><th scope="col">NACE 2.1-UA</th><th scope="col">Назва</th><th scope="col">Тип</th></tr></thead>
                    <tbody>
@php $prev = null; @endphp
@foreach ($s['rows'] as $r)
@php $rep = $prev === $r['kved']; $prev = $r['kved']; @endphp
<tr data-t="{{ $r['type'] }}"@if ($rep) class="r"@endif><td><a href="{{ $path('kved', $r['kved']) }}">{{ $r['kved'] }}</a></td><td>{{ $rep ? '' : $r['kved_title'] }}</td><td>@if ($r['nace'])<a href="{{ $path('nace', $r['nace']) }}">{{ $r['nace'] }}</a>@else—@endif</td><td>{{ $r['nace_title'] }}</td><td>@if ($r['type'])<b class="{{ $tcls[$r['type']] ?? 'c' }}">{{ $r['type'] }}</b>@endif</td></tr>
@endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach

    {{-- FAQ --}}
    <section class="mt-14 max-w-4xl" aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="text-2xl font-bold mb-6" style="color:#0F1923">Питання про перехід на NACE 2.1-UA</h2>
        <div class="space-y-3">
            @foreach ($faqs as [$q, $a])
                <details class="group rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
                    <summary class="cursor-pointer font-semibold" style="color:#0F1923">{{ $q }}</summary>
                    <p class="mt-3 text-sm leading-relaxed" style="color:#334155">{{ $a }}</p>
                </details>
            @endforeach
        </div>
        <p class="mt-6 text-sm">
            <a href="{{ route('guide.fop') }}" class="font-semibold underline hover:no-underline" style="color:#1A5FBE">Популярні КВЕД для ФОП і групи єдиного податку →</a>
            <span class="mx-2" style="color:#CBD5E1">·</span>
            <a href="{{ route('info') }}" class="font-semibold underline hover:no-underline" style="color:#1A5FBE">Усі питання та відповіді</a>
        </p>
    </section>
</div>

<x-partner-services class="pt-4 pb-16" />

<style>
.mt{width:100%;min-width:720px;font-size:.875rem;border-collapse:collapse}
.mt th{background:#F8F9FC;color:#475569;text-align:left;font-weight:600;padding:.6rem 1rem}
.mt td{padding:.5rem 1rem;vertical-align:top;color:#334155;border-top:1px solid #F1F5F9}
.mt td:nth-child(1),.mt td:nth-child(3),.mt td:nth-child(5){white-space:nowrap;font-family:var(--font-mono,ui-monospace,monospace);font-weight:700}
.mt th:nth-child(1){width:6rem}.mt th:nth-child(3){width:7rem}.mt th:nth-child(5){width:5rem}
.mt td:nth-child(1) a{color:#1A5FBE}.mt td:nth-child(3) a{color:#059669}.mt tr.r td:nth-child(1) a{color:#94A3B8}
.mt b{display:inline-block;border-radius:.375rem;padding:.05rem .4rem;font-size:.75rem}
.mt b.a{color:#15803D;background:#DCFCE7}.mt b.b{color:#0369A1;background:#E0F2FE}.mt b.c{color:#B45309;background:#FEF3C7}
</style>
<script>
(function () {
    var input = document.getElementById('map-filter'), type = document.getElementById('map-type'), count = document.getElementById('map-count');
    var rows = Array.prototype.slice.call(document.querySelectorAll('.mt tbody tr'));
    var sections = Array.prototype.slice.call(document.querySelectorAll('.map-section'));
    // Текст для пошуку: рядок-повтор успадковує назву КВЕД попереднього рядка
    var last = '';
    var idx = rows.map(function (r) {
        var c = r.cells;
        if (!r.classList.contains('r')) last = c[1].textContent;
        return (c[0].textContent + ' ' + last + ' ' + c[2].textContent + ' ' + c[3].textContent).toLowerCase();
    });
    var timer;
    function apply() {
        var q = input.value.trim().toLowerCase().replace(',', '.'), t = type.value, shown = 0;
        rows.forEach(function (r, i) {
            var ok = (!q || idx[i].indexOf(q) !== -1) && (!t || r.dataset.t === t);
            r.hidden = !ok;
            if (ok) shown++;
        });
        sections.forEach(function (s) { s.hidden = !s.querySelector('.mt tbody tr:not([hidden])'); });
        count.textContent = (q || t) ? ('Знайдено рядків: ' + shown) : '';
    }
    input.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(apply, 120); });
    type.addEventListener('change', apply);
})();
</script>
@endsection
