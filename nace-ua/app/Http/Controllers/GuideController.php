<?php

namespace App\Http\Controllers;

use App\Models\Kved2010;
use App\Services\MappingService;
use App\Support\FopGuide;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Тематичні сторінки: «КВЕД для ФОП» і «Таблиця відповідності КВЕД-2010 → NACE 2.1-UA».
 */
class GuideController extends Controller
{
    public const TABLE_EDITION = '24.11.2026';

    /**
     * Рядки таблиці відповідності: клас КВЕД-2010 → клас NACE 2.1-UA (+ секція КВЕД).
     *
     * @return array<int, array{section:string,section_title:string,kved:string,kved_title:string,nace:?string,nace_title:?string,type:?string}>
     */
    private function tableRows(): array
    {
        return Cache::remember('guide:table-rows', now()->addDay(), function () {
            return DB::table('kved_2010 as k')
                ->where('k.level', 'CLASS')
                ->join('kved_2010 as g', 'g.id', '=', 'k.parent_id')
                ->join('kved_2010 as d', 'd.id', '=', 'g.parent_id')
                ->join('kved_2010 as s', 's.id', '=', 'd.parent_id')
                ->leftJoin('transition_mapping as m', 'm.old_kved_id', '=', 'k.id')
                ->leftJoin('nace_2027 as n', 'n.id', '=', 'm.new_nace_id')
                ->orderBy('k.code')->orderBy('n.code')
                ->get(['s.code as section', 's.title as section_title', 'k.code as kved', 'k.title as kved_title', 'n.code as nace', 'n.title as nace_title', 'm.transition_type as type'])
                ->map(fn ($r) => [
                    'section' => $r->section,
                    'section_title' => trim(preg_replace('/\s+/', ' ', $r->section_title)),
                    'kved' => $r->kved,
                    'kved_title' => trim(preg_replace('/\s+/', ' ', $r->kved_title)),
                    'nace' => $r->nace,
                    'nace_title' => $r->nace_title !== null ? trim(preg_replace('/\s+/', ' ', $r->nace_title)) : null,
                    'type' => $r->type,
                ])->all();
        });
    }

    public function table(): View
    {
        $rows = $this->tableRows();

        // Статистика за класами КВЕД-2010: автоматично (усі рядки 1:1 / n:1) чи потрібен вибір
        $byKved = [];
        foreach ($rows as $r) {
            $byKved[$r['kved']][] = $r['type'];
        }
        $auto = 0;
        foreach ($byKved as $types) {
            if (array_filter($types) && ! array_diff($types, ['1:1', 'n:1'])) {
                $auto++;
            }
        }
        $typeCounts = array_count_values(array_filter(array_column($rows, 'type')));

        $sections = [];
        foreach ($rows as $r) {
            $sections[$r['section']]['title'] = $r['section_title'];
            $sections[$r['section']]['rows'][] = $r;
        }
        ksort($sections);

        return view('pages.guide.table', [
            'sections' => $sections,
            'rowCount' => count($rows),
            'kvedCount' => count($byKved),
            'autoCount' => $auto,
            'typeCounts' => $typeCounts,
            'edition' => self::TABLE_EDITION,
            'canonical' => route('guide.table'),
        ]);
    }

    public function tableCsv(): Response
    {
        $csv = Cache::remember('guide:table-csv', now()->addDay(), function () {
            $out = fopen('php://temp', 'r+');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Код КВЕД-2010', 'Назва КВЕД-2010', 'Код NACE 2.1-UA', 'Назва NACE 2.1-UA', 'Тип відповідності'], ';');
            foreach ($this->tableRows() as $r) {
                fputcsv($out, [$r['kved'], $r['kved_title'], $r['nace'] ?? '', $r['nace_title'] ?? '', $r['type'] ?? ''], ';');
            }
            rewind($out);

            return stream_get_contents($out);
        });

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="kved-2010-nace-2.1-ua-' . str_replace('.', '-', self::TABLE_EDITION) . '.csv"',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    public function fop(): View
    {
        $data = Cache::remember('guide:fop', now()->addDay(), function () {
            $codes = FopGuide::hubCodes();
            $titles = Kved2010::where('level', 'CLASS')->whereIn('code', $codes)->get(['id', 'code', 'title'])->keyBy('code');
            $service = app(MappingService::class);

            $categories = [];
            foreach (FopGuide::CATEGORIES as $name => $items) {
                foreach ($items as $code => $type) {
                    if (! $titles->has($code)) {
                        continue;
                    }
                    $mappings = $service->naceFor($titles[$code]);
                    $categories[$name][] = [
                        'code' => $code,
                        'title' => trim(preg_replace('/\s+/', ' ', $titles[$code]->title)),
                        'groups' => FopGuide::groups($type),
                        'nace' => array_map(fn ($m) => ['code' => $m['code'], 'url' => $m['url']], $mappings),
                        'auto' => MappingService::isAutomatic($mappings),
                        'note' => FopGuide::hubNote($code),
                        'detailed' => FopGuide::hasDetails($code),
                    ];
                }
            }

            return $categories;
        });

        return view('pages.guide.fop', [
            'categories' => $data,
            'canonical' => route('guide.fop'),
        ]);
    }
}
