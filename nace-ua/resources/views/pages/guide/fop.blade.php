@extends('layouts.app')

@php
    $title = 'КВЕД для ФОП: популярні коди, групи єдиного податку і нові коди 2027';
    $description = 'КВЕД, які найчастіше обирають ФОП: IT, торгівля, послуги, будівництво. Для кожного коду — дозволені групи єдиного податку і новий код NACE 2.1-UA з 2027 року.';
    $mark = [
        'yes' => ['✓', '#15803D', '#DCFCE7', 'так'],
        'limited' => ['≈', '#B45309', '#FEF3C7', 'з обмеженнями'],
        'no' => ['✕', '#B91C1C', '#FEE2E2', 'ні'],
    ];
    $slug = fn ($name) => 'cat-' . substr(md5($name), 0, 6);
    $faqs = [
        ['Скільки КВЕДів може бути у ФОП?', 'Один основний і скільки завгодно додаткових. Але кожен код, внесений до реєстру платників єдиного податку, має бути дозволений вашій групі, тож додавати коди «про запас» немає сенсу.'],
        ['Що буде, якщо отримати дохід не за своїм КВЕДом?', 'Для ФОП 1–2 груп дохід від діяльності, не зазначеної в реєстрі платників єдиного податку, оподатковується за ставкою 15% (п. 293.4 ПКУ). Тому новий напрям варто внести до реєстру до першої оплати за ним.'],
        ['Чи треба переходити на коди NACE 2.1-UA з 1 січня 2027 року?', 'Одномоментно — ні. Протягом 2027 року в ЄДР використовуються обидві класифікації, коди NACE 2.1-UA вносяться за заявою. Податковий кодекс у главі про спрощену систему поки посилається на КВЕД-2010.'],
        ['Як додати КВЕД для ФОП?', 'Подайте заяву про зміну відомостей у ЄДР через «Дію», ЦНАП або нотаріуса. Платнику єдиного податку також потрібно подати до податкової заяву про зміну видів діяльності.'],
    ];
@endphp

@push('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'FAQPage',
    'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    @include('partials.breadcrumbs', ['breadcrumbs' => [['title' => 'КВЕД для ФОП', 'route' => route('guide.fop'), 'active' => true, 'mono' => false]]])

    <header class="mb-10 max-w-4xl">
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-4" style="color:#0F1923">КВЕД для ФОП: популярні коди за видами діяльності</h1>
        <p class="text-lg leading-relaxed" style="color:#5A6A7F">
            Коди КВЕД-2010, які найчастіше обирають підприємці. Для кожного — чи підходить він 1, 2 і 3 групі єдиного податку та на який код NACE 2.1-UA переходить з 2027 року.
        </p>
    </header>

    {{-- Групи коротко --}}
    <section class="mb-10" aria-labelledby="groups-heading">
        <h2 id="groups-heading" class="text-2xl font-bold mb-4" style="color:#0F1923">Що дозволено кожній групі</h2>
        <div class="grid gap-4 md:grid-cols-3">
            <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
                <h3 class="font-bold mb-2" style="color:#0F1923">1 група</h3>
                <p class="text-sm leading-relaxed" style="color:#334155">Лише роздрібний продаж з торговельних місць на ринках і побутові послуги населенню з закритого переліку (п. 291.7 ПКУ). Без найманих працівників, ліміт доходу — 167 мінімальних зарплат.</p>
            </div>
            <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
                <h3 class="font-bold mb-2" style="color:#0F1923">2 група</h3>
                <p class="text-sm leading-relaxed" style="color:#334155">Послуги населенню та платникам єдиного податку, виробництво й продаж товарів будь-яким покупцям, ресторанне господарство. До 10 найманих, ліміт — 834 мінімальні зарплати. Посередництво з нерухомістю — лише 3 група.</p>
            </div>
            <div class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
                <h3 class="font-bold mb-2" style="color:#0F1923">3 група</h3>
                <p class="text-sm leading-relaxed" style="color:#334155">Без обмежень за колом клієнтів: компанії на загальній системі, іноземні замовники. Наймані — без обмежень, ліміт — 1167 мінімальних зарплат.</p>
            </div>
        </div>
        <div class="mt-4 rounded-2xl border p-5" style="background:#FEF2F2; border-color:#FECACA">
            <h3 class="font-bold mb-2" style="color:#991B1B">Не можна на жодній групі (п. 291.5 ПКУ)</h3>
            <p class="text-sm leading-relaxed" style="color:#7F1D1D">
                Зокрема: підакцизні товари (крім роздрібного продажу пива, сидру, перрі, столових вин і пального в ємностях до 20 л), обмін валют, гральний бізнес,
                фінансове посередництво (крім страхових агентів), управління підприємствами, поштові послуги (крім кур'єрських), продаж предметів мистецтва й антикваріату,
                видобування та продаж корисних копалин (крім місцевого значення), технічні випробування й дослідження (71.20), аудит,
                оренда землі понад 0,2 га, житла понад 100 м² або нежитлових приміщень понад 300 м².
            </p>
        </div>
        <p class="mt-3 text-xs" style="color:#64748B">За Податковим кодексом станом на {{ \App\Support\FopGuide::CHECKED_AT }} Групу визначає не лише код, а й зміст діяльності та коло клієнтів.</p>
    </section>

    {{-- Зміст --}}
    <nav class="mb-8" aria-label="Розділи">
        <ul class="flex flex-wrap gap-2">
            @foreach ($categories as $name => $items)
                <li><a href="#{{ $slug($name) }}" class="inline-block rounded-full border bg-white px-3 py-1.5 text-sm font-medium hover:border-blue-300" style="border-color:#E2E8F2; color:#1A5FBE">{{ $name }}</a></li>
            @endforeach
        </ul>
    </nav>

    <p class="mb-6 flex flex-wrap gap-x-5 gap-y-1 text-sm" style="color:#5A6A7F">
        @foreach ($mark as [$sym, $fg, $bg, $label])
            <span><span class="inline-flex h-6 w-6 items-center justify-center rounded-md font-bold" style="color:{{ $fg }}; background:{{ $bg }}" aria-hidden="true">{{ $sym }}</span> {{ $label }}</span>
        @endforeach
    </p>

    @foreach ($categories as $name => $items)
        <section id="{{ $slug($name) }}" class="mb-10 scroll-mt-24" aria-labelledby="{{ $slug($name) }}-h">
            <h2 id="{{ $slug($name) }}-h" class="text-xl font-bold mb-3" style="color:#0F1923">{{ $name }}</h2>
            <div class="overflow-x-auto rounded-2xl border bg-white" style="border-color:#E2E8F2">
                <table class="ft">
                    <thead><tr><th scope="col">КВЕД</th><th scope="col">Вид діяльності</th><th scope="col">1 гр.</th><th scope="col">2 гр.</th><th scope="col">3 гр.</th><th scope="col">Новий код 2027</th></tr></thead>
                    <tbody>
@foreach ($items as $it)
@php $url = parse_url(\App\Support\CatalogUrl::for('kved', $it['code']), PHP_URL_PATH); $nc = count($it['nace']); @endphp
<tr><td><a href="{{ $url }}">{{ $it['code'] }}</a></td><td><a href="{{ $url }}">{{ $it['title'] }}</a>@if ($it['note'])<small>{{ $it['note'] }}</small>@endif</td>@foreach ($it['groups'] as $g => [$status, $text])<td><i class="{{ $status }}" title="{{ $text }}" role="img" aria-label="{{ $g }} група: {{ $mark[$status][3] }}">{{ $mark[$status][0] }}</i></td>@endforeach<td>@forelse (array_slice($it['nace'], 0, 3) as $n)<a href="{{ parse_url($n['url'], PHP_URL_PATH) }}">{{ $n['code'] }}</a>@if (! $loop->last), @endif @empty—@endforelse @if ($nc > 3)<a class="m" href="{{ $url }}">ще {{ $nc - 3 }} → обрати</a>@elseif ($nc > 1)<span class="m">потрібно обрати</span>@endif</td></tr>
@endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach

    {{-- Як обрати --}}
    <section class="mt-14 max-w-4xl" aria-labelledby="how-heading">
        <h2 id="how-heading" class="text-2xl font-bold mb-4" style="color:#0F1923">Як підібрати КВЕД без помилок</h2>
        <ol class="space-y-3 list-decimal pl-5 text-base leading-relaxed" style="color:#334155">
            <li>Сформулюйте, за що саме вам платитимуть: послуга, продаж товару чи виробництво, і хто клієнт — люди, ФОП, компанії чи іноземці.</li>
            <li>Знайдіть клас у <a href="{{ route('catalog.index', ['standard' => 'kved']) }}" class="underline" style="color:#1A5FBE">каталозі КВЕД-2010</a> і перевірте блоки «включає» та «не включає»: вони часто відсилають до точнішого коду.</li>
            <li>Звірте код із групою єдиного податку: таблиці вище показують загальне правило, а для найпопулярніших кодів на їхніх сторінках є докладний розбір.</li>
            <li>Подивіться, на який код NACE 2.1-UA він переходить з 2027 року. Якщо варіантів кілька, обирайте за фактичною діяльністю — <a href="{{ route('guide.table') }}" class="underline" style="color:#1A5FBE">таблиця відповідності</a> допоможе.</li>
        </ol>
    </section>

    {{-- FAQ --}}
    <section class="mt-14 max-w-4xl" aria-labelledby="faq-heading">
        <h2 id="faq-heading" class="text-2xl font-bold mb-6" style="color:#0F1923">Питання про КВЕД для ФОП</h2>
        <div class="space-y-3">
            @foreach ($faqs as [$q, $a])
                <details class="rounded-2xl border bg-white p-5" style="border-color:#E2E8F2">
                    <summary class="cursor-pointer font-semibold" style="color:#0F1923">{{ $q }}</summary>
                    <p class="mt-3 text-sm leading-relaxed" style="color:#334155">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
</div>

<x-partner-services class="pt-4 pb-16" />

<style>
.ft{width:100%;min-width:720px;font-size:.875rem;border-collapse:collapse}
.ft th{background:#F8F9FC;color:#475569;text-align:left;font-weight:600;padding:.6rem 1rem}
.ft th:nth-child(n+3):nth-child(-n+5){text-align:center;width:3.5rem;padding:.6rem .5rem}
.ft th:nth-child(1){width:6rem}.ft th:nth-child(6){width:9rem}
.ft td{padding:.6rem 1rem;vertical-align:top;color:#334155;border-top:1px solid #F1F5F9}
.ft td:nth-child(n+3):nth-child(-n+5){text-align:center;padding:.6rem .5rem}
.ft td:nth-child(1),.ft td:nth-child(6){font-family:var(--font-mono,ui-monospace,monospace);font-weight:700}
.ft td:nth-child(1) a{color:#1A5FBE}.ft td:nth-child(2) a:hover{text-decoration:underline}.ft td:nth-child(6) a{color:#059669}
.ft small{display:block;margin-top:.25rem;font-size:.75rem;color:#92400E}
.ft .m{display:block;font-family:inherit;font-size:.75rem;font-weight:600;color:#B45309}
.ft td a.m{color:#B45309}
.ft i{display:inline-flex;width:1.5rem;height:1.5rem;align-items:center;justify-content:center;border-radius:.375rem;font-style:normal;font-weight:700;cursor:help}
.ft i.yes{color:#15803D;background:#DCFCE7}.ft i.limited{color:#B45309;background:#FEF3C7}.ft i.no{color:#B91C1C;background:#FEE2E2}
</style>
@endsection
