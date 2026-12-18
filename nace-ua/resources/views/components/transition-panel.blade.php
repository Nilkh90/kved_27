@props([
    'standard',          // стандарт поточної сторінки
    'code',              // модель класу
    'mappings' => [],
    'isAutomatic' => false,
])

@php
    $isNace = $standard === 'nace';
    $typeLabels = [
        '1:1' => ['Один до одного', '#15803D', '#DCFCE7'],
        'n:1' => ['Кілька кодів → один', '#0369A1', '#E0F2FE'],
        '1:n' => ['Розподіл на кілька кодів', '#B45309', '#FEF3C7'],
        'n:m' => ['Частковий перерозподіл', '#B45309', '#FEF3C7'],
    ];
    $count = count($mappings);
@endphp

<section {{ $attributes->merge(['class' => 'rounded-3xl border overflow-hidden shadow-sm']) }} style="border-color:#E2E8F2" aria-labelledby="transition-heading">
    <div class="px-6 py-5 sm:px-8 border-b" style="background:#F8F9FC; border-color:#E2E8F2">
        <h2 id="transition-heading" class="text-lg font-bold" style="color:#0F1923">
            @if ($isNace)
                Відповідність у КВЕД-2010: з яких кодів переходять у {{ $code->code }}
            @else
                Код {{ $code->code }} у новій класифікації NACE 2.1-UA
            @endif
        </h2>

        @if (! $isNace && $count)
            @if ($isAutomatic)
                <p class="mt-3 flex items-start gap-2 text-sm font-medium" style="color:#15803D">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    <span>Однозначна відповідність: Держстат перекодує цей вид діяльності у своєму реєстрі автоматично. Внесення нового коду до ЄДР відбувається за заявою.</span>
                </p>
            @else
                <p class="mt-3 flex items-start gap-2 text-sm font-medium" style="color:#B45309">
                    <svg class="mt-0.5 h-5 w-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/></svg>
                    @if ($count > 1)
                        <span>Діяльність за цим кодом розподіляється між кількома кодами NACE 2.1-UA ({{ $count }}). Новий код потрібно обрати самостійно — за фактичним видом діяльності.</span>
                    @else
                        <span>Частковий перерозподіл: частина видів діяльності переходить до інших кодів. Перевірте пояснення нижче, перш ніж обирати новий код.</span>
                    @endif
                </p>
            @endif
        @endif
    </div>

    @if ($count)
        <ul class="divide-y divide-slate-200">
            @foreach ($mappings as $m)
                @php [$label, $fg, $bg] = $typeLabels[$m['type']] ?? [$m['type'], '#64748B', '#F1F5F9']; @endphp
                <li class="px-6 py-5 sm:px-8 bg-white">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                        <a href="{{ $m['url'] }}" class="inline-flex w-fit items-center rounded-xl px-3 py-1.5 font-mono text-lg font-bold transition-opacity hover:opacity-80"
                           style="{{ $isNace ? 'background:#EEF4FF; color:#1A5FBE' : 'background:#ECFDF5; color:#059669' }}">{{ $m['code'] }}</a>
                        <div class="flex-1 min-w-0">
                            <a href="{{ $m['url'] }}" class="font-semibold hover:underline" style="color:#0F1923">{{ $m['title'] }}</a>
                            <div class="mt-1.5">
                                <span class="inline-block rounded-md px-2 py-0.5 text-xs font-semibold" style="color:{{ $fg }}; background:{{ $bg }}">{{ $m['type'] }} · {{ $label }}</span>
                            </div>
                            @if ($m['note'])
                                <div class="mt-2 text-sm leading-relaxed whitespace-pre-line" style="color:#5A6A7F">{{ preg_replace("/(^|\n)\s*'\s*-/u", '$1-', $m['note']) }}</div>
                            @endif
                        </div>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="px-6 py-5 sm:px-8 text-sm bg-white" style="color:#5A6A7F">
            @if ($isNace)
                Новий клас: у КВЕД-2010 прямого відповідника немає.
            @else
                У таблиці відповідності Держстату для цього коду немає даних.
            @endif
        </p>
    @endif

    <p class="px-6 py-3 sm:px-8 text-xs border-t" style="background:#F8F9FC; border-color:#E2E8F2; color:#64748B">
        Джерело: <a href="https://stat.gov.ua/uk/pages/vprovadzhennya-nace-21-ua" target="_blank" rel="noopener nofollow" class="underline hover:no-underline">таблиця відповідності КВЕД-2010 — NACE 2.1-UA, Держстат</a>, редакція 24.11.2026.
    </p>
</section>
