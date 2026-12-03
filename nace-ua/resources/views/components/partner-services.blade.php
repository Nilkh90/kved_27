@props([
    'variant' => 'full',   // full | inline
    'heading' => null,
    'lead' => null,
    'highlight' => null,   // kved | reg | buh — яку картку підсвітити
])

@php
    $services = [
        'kved' => [
            'title' => 'Додати або змінити КВЕД',
            'text' => 'Підберемо види діяльності, внесемо зміни до ЄДР і реєстру платників єдиного податку.',
            'cta' => 'Змінити КВЕД',
            'url' => 'https://jurkommers.ua/ua/corporate/smena-kved-fop/',
            'icon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z',
        ],
        'reg' => [
            'title' => 'Реєстрація ФОП',
            'text' => 'Допоможемо обрати КВЕДи та групу оподаткування, зареєструємо ФОП онлайн.',
            'cta' => 'Зареєструвати ФОП',
            'url' => 'https://jurkommers.ua/ua/corporate/registratsiya-fop/',
            'icon' => 'M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z',
        ],
        'buh' => [
            'title' => 'Бухгалтерський супровід ФОП',
            'text' => 'Облік, звіти й податки, супровід із ПРРО. Бухгалтер стежить за строками та лімітами єдиного податку.',
            'cta' => 'Бухгалтерія для ФОП',
            'url' => 'https://jurkommers.ua/ua/accounting/fop/',
            'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z',
        ],
    ];
    $heading ??= 'Потрібна допомога з КВЕДами чи обліком?';
    $lead ??= 'Наш партнер — юридична компанія «ЮрКоммерс» — зробить усе під ключ: від реєстрації до щомісячної звітності.';
@endphp

@if ($variant === 'inline')
    {{-- Компактний рядок посилань (для сторінок кодів) --}}
    <aside {{ $attributes->merge(['class' => 'rounded-2xl border p-5 sm:p-6']) }} style="border-color:#E2E8F2; background:linear-gradient(135deg,#F8FAFF 0%,#FFFFFF 100%)" aria-label="Послуги партнера">
        <p class="text-base font-bold mb-1" style="color:#0F1923">{{ $heading }}</p>
        <p class="text-sm mb-4" style="color:#5A6A7F">{{ $lead }}</p>
        <ul class="grid gap-3 sm:grid-cols-3">
            @foreach ($services as $key => $s)
                <li>
                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener"
                       class="group flex h-full items-center gap-3 rounded-xl border px-4 py-3 text-sm font-semibold transition-all hover:-translate-y-0.5 hover:shadow-md {{ $highlight === $key ? 'text-white' : '' }}"
                       style="{{ $highlight === $key ? 'background:var(--color-primary); border-color:var(--color-primary)' : 'background:#FFFFFF; border-color:#E2E8F2; color:#0F1923' }}">
                        <svg class="h-5 w-5 flex-shrink-0 {{ $highlight === $key ? 'text-white' : '' }}" style="{{ $highlight === $key ? '' : 'color:var(--color-primary)' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $s['icon'] }}"/></svg>
                        <span class="flex-1">{{ $s['title'] }}</span>
                        <svg class="h-4 w-4 flex-shrink-0 opacity-60 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                    </a>
                </li>
            @endforeach
        </ul>
    </aside>
@else
    {{-- Повний блок із картками (головна, каталог) --}}
    <section {{ $attributes->merge(['class' => 'py-16']) }} aria-labelledby="partner-services-heading">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-10">
                <span class="inline-block text-xs font-bold uppercase tracking-widest px-3 py-1 rounded-full mb-4" style="background:#EEF4FF; color:#1A5FBE">Послуги для бізнесу</span>
                <h2 id="partner-services-heading" class="text-3xl font-bold tracking-tight" style="color:#0F1923">{{ $heading }}</h2>
                <p class="mt-3 text-lg" style="color:#5A6A7F">{{ $lead }}</p>
            </div>
            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($services as $key => $s)
                    <a href="{{ $s['url'] }}" target="_blank" rel="noopener"
                       class="group relative flex flex-col rounded-3xl border p-7 transition-all hover:-translate-y-1 hover:shadow-xl"
                       style="background:#FFFFFF; border-color:{{ $highlight === $key ? 'var(--color-primary)' : '#E2E8F2' }}">
                        <div class="mb-5 flex h-12 w-12 items-center justify-center rounded-2xl transition-colors group-hover:text-white" style="background:#EEF4FF; color:var(--color-primary)">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $s['icon'] }}"/></svg>
                        </div>
                        <h3 class="text-lg font-bold mb-2" style="color:#0F1923">{{ $s['title'] }}</h3>
                        <p class="text-sm leading-relaxed flex-1" style="color:#5A6A7F">{{ $s['text'] }}</p>
                        <span class="mt-6 inline-flex items-center gap-2 text-sm font-bold" style="color:var(--color-primary)">
                            {{ $s['cta'] }}
                            <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
            <p class="mt-6 text-center text-xs" style="color:#64748B">Послуги надає юридична компанія «ЮрКоммерс» (jurkommers.ua). kved.biz.ua — безкоштовний довідник.</p>
        </div>
    </section>
@endif
