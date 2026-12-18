@props([
    'code',      // модель класу КВЕД-2010
])

@php
    $d = \App\Support\FopGuide::details($code->code);
    $groups = $d ? \App\Support\FopGuide::groups($d['type']) : [];
    $style = [
        'yes' => ['Так', '#15803D', '#DCFCE7'],
        'limited' => ['З обмеженнями', '#B45309', '#FEF3C7'],
        'no' => ['Ні', '#B91C1C', '#FEE2E2'],
    ];
    $related = $d ? \App\Models\Kved2010::where('level', 'CLASS')->whereIn('code', $d['related'])->orderBy('code')->get(['code', 'title']) : collect();
@endphp

@if ($d)
<section {{ $attributes->merge(['class' => 'rounded-3xl border bg-white shadow-sm overflow-hidden']) }} style="border-color:#E2E8F2" aria-labelledby="fop-heading">
    <div class="px-6 py-5 sm:px-8 border-b" style="background:#F8F9FC; border-color:#E2E8F2">
        <h2 id="fop-heading" class="text-lg font-bold" style="color:#0F1923">КВЕД {{ $code->code }} для ФОП: кому підходить і яка група єдиного податку</h2>
    </div>
    <div class="px-6 py-6 sm:px-8 space-y-6">
        <p class="leading-relaxed" style="color:#334155">{{ $d['who'] }}</p>

        <div>
            <h3 class="text-sm font-semibold uppercase tracking-wide mb-3" style="color:#5A6A7F">Групи єдиного податку</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left" style="color:#64748B">
                            <th scope="col" class="py-2 pr-4 font-semibold">Група</th>
                            <th scope="col" class="py-2 pr-4 font-semibold">Можна?</th>
                            <th scope="col" class="py-2 font-semibold">Умова</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @foreach ($groups as $g => [$status, $text])
                            @php [$label, $fg, $bg] = $style[$status]; @endphp
                            <tr>
                                <th scope="row" class="py-2.5 pr-4 font-semibold whitespace-nowrap" style="color:#0F1923">{{ $g }} група</th>
                                <td class="py-2.5 pr-4 whitespace-nowrap"><span class="inline-block rounded-md px-2 py-0.5 text-xs font-semibold" style="color:{{ $fg }}; background:{{ $bg }}">{{ $label }}</span></td>
                                <td class="py-2.5" style="color:#334155">{{ $text }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs" style="color:#64748B">За ст. 291.4, 291.5, 291.7 Податкового кодексу станом на {{ \App\Support\FopGuide::CHECKED_AT }} Група визначається змістом діяльності та колом клієнтів, а не лише кодом.</p>
        </div>

        @if (!empty($d['notes']))
            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wide mb-3" style="color:#5A6A7F">На що звернути увагу</h3>
                <ul class="space-y-2 text-sm" style="color:#334155">
                    @foreach ($d['notes'] as $note)
                        <li class="flex gap-2">
                            <span class="mt-1.5 h-1.5 w-1.5 flex-shrink-0 rounded-full" style="background:#1A5FBE" aria-hidden="true"></span>
                            <span>{{ $note }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($related->isNotEmpty())
            <div>
                <h3 class="text-sm font-semibold uppercase tracking-wide mb-3" style="color:#5A6A7F">Часто додають разом із {{ $code->code }}</h3>
                <ul class="grid gap-2 sm:grid-cols-2">
                    @foreach ($related as $r)
                        <li>
                            <a href="{{ \App\Support\CatalogUrl::for('kved', $r->code) }}" class="group flex items-start gap-3 rounded-xl border p-3 transition-colors hover:border-blue-300" style="border-color:#E2E8F2">
                                <span class="flex-shrink-0 rounded-md px-2 py-0.5 font-mono text-sm font-bold" style="background:#EEF4FF; color:#1A5FBE">{{ $r->code }}</span>
                                <span class="text-sm leading-snug group-hover:text-blue-700" style="color:#0F1923">{{ trim($r->title) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <p class="text-sm"><a href="{{ route('guide.fop') }}" class="font-semibold underline hover:no-underline" style="color:#1A5FBE">Усі популярні КВЕД для ФОП за видами діяльності →</a></p>
    </div>
</section>
@endif
