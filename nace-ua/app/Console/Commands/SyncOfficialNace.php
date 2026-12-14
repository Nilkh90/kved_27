<?php

namespace App\Console\Commands;

use App\Models\Kved2010;
use App\Models\Nace2027;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Синхронізація з офіційними даними Держстату:
 *  - назви NACE 2.1-UA всіх рівнів (наказ №191 зі змінами наказом №246);
 *  - назви класів КВЕД-2010 (з таблиці відповідності);
 *  - таблиця відповідності КВЕД-2010 → NACE 2.1-UA.
 *
 * Джерело: database/data/nace_official_*.json (збирається скриптом
 * sources/official_2026-11/build_official.py з файлів stat.gov.ua).
 */
class SyncOfficialNace extends Command
{
    protected $signature = 'nace:sync-official
        {--file=database/data/nace_official_2026-11-24.json}
        {--dry-run : Лише показати, що зміниться}';

    protected $description = 'Оновити назви NACE/КВЕД і таблицю відповідності з офіційних даних Держстату';

    public function handle(): int
    {
        $path = base_path($this->option('file'));
        if (! is_file($path)) {
            $this->error("Файл не знайдено: $path");
            return self::FAILURE;
        }

        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $dry = (bool) $this->option('dry-run');

        $nace = Nace2027::all()->keyBy('code');
        $kved = Kved2010::all()->keyBy('code');

        // 1. Позиції NACE, яких немає в офіційній класифікації (артефакти імпорту)
        $orphans = $nace->filter(fn ($n) => ! isset($data['nace_titles'][$n->code]));
        foreach ($orphans as $o) {
            $children = Nace2027::where('parent_id', $o->id)->count();
            $this->warn("NACE без відповідника в офіційному тексті: {$o->code} [{$o->level}] «{$o->title}», дочірніх: $children");
        }

        // 2. Назви NACE
        $naceChanges = [];
        foreach ($data['nace_titles'] as $code => $title) {
            if (! $nace->has($code)) {
                $this->warn("Офіційний код NACE відсутній у БД: $code");
                continue;
            }
            if (trim($nace[$code]->title) !== $title) {
                $naceChanges[$code] = $title;
            }
        }

        // 3. Назви КВЕД-2010 (класи)
        $kvedChanges = [];
        foreach ($data['kved_titles'] as $code => $title) {
            if ($kved->has($code) && trim($kved[$code]->title) !== $title) {
                $kvedChanges[$code] = $title;
            }
        }

        // 4. Відповідності
        $rows = [];
        $missing = [];
        foreach ($data['mappings'] as $m) {
            $k = $kved->get($m['kved']);
            $n = $nace->get($m['nace']);
            if (! $k || ! $n) {
                $missing[] = "{$m['kved']}→{$m['nace']}";
                continue;
            }
            $rows[] = [
                'old_kved_id' => $k->id,
                'new_nace_id' => $n->id,
                'transition_type' => $m['type'],
                // 1:1 та n:1 — автоматичне перекодування в реєстрі Держстату;
                // 1:n та n:m — суб'єкт сам обирає новий код.
                'action_required' => in_array($m['type'], ['1:n', 'n:m'], true),
                'transition_comment' => $m['note'],
                'view_count' => 0,
                'created_at' => now(),
            ];
        }

        $this->table(['Що', 'Кількість'], [
            ['Назви NACE до оновлення', count($naceChanges)],
            ['Назви КВЕД до оновлення', count($kvedChanges)],
            ['Зайві позиції NACE (без дітей буде видалено)', $orphans->count()],
            ['Рядків відповідності', count($rows)],
            ['Пропущено (код не знайдено)', count($missing)],
        ]);
        if ($missing) {
            $this->warn('Пропущені: ' . implode(', ', array_slice($missing, 0, 30)));
        }

        if ($dry) {
            foreach (array_slice($naceChanges, 0, 10, true) as $c => $t) {
                $this->line("  NACE $c: «{$nace[$c]->title}» → «{$t}»");
            }
            foreach (['nace_2027', 'kved_2010'] as $table) {
                $this->info("Батьків до виправлення у $table: " . $this->repairParents($table, true));
            }
            $this->info('Dry run: змін не внесено.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($naceChanges, $kvedChanges, $rows, $orphans) {
            foreach ($naceChanges as $code => $title) {
                Nace2027::where('code', $code)->update(['title' => $title, 'updated_at' => now()]);
            }
            foreach ($kvedChanges as $code => $title) {
                Kved2010::where('code', $code)->update(['title' => $title, 'updated_at' => now()]);
            }
            foreach ($orphans as $o) {
                if (Nace2027::where('parent_id', $o->id)->doesntExist()) {
                    $o->delete();
                }
            }
            DB::table('transition_mapping')->delete();
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('transition_mapping')->insert($chunk);
            }
        });

        // 5. Виправлення «Включає» у класах КВЕД, де при імпорті туди потрапив дубль «Не включає»
        //    (дані — з оригінальних HTML Держстату, html_source/KVED2010).
        $fixPath = base_path('database/data/kved_includes_fix.json');
        if (is_file($fixPath)) {
            $fixed = 0;
            foreach (json_decode(file_get_contents($fixPath), true) as $code => $items) {
                $fixed += DB::table('kved_2010')
                    ->where('code', $code)
                    ->whereRaw('includes::text = excludes::text')
                    ->update(['includes' => json_encode($items, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
            $this->info("Виправлено «Включає» у КВЕД: $fixed");
        }

        // 6. Ієрархія: parent_id груп і класів виводиться з коду (59.2 → 59, 59.12 → 59.1).
        //    Старий імпорт прив'язав частину позицій до чужих батьків (59.12 → 60.3),
        //    через що канонічні URL віддавали 404.
        foreach (['nace_2027', 'kved_2010'] as $table) {
            $fixedParents = $this->repairParents($table, $dry);
            $this->info("Виправлено батьків у $table: $fixedParents");
        }

        Cache::forget('sitemap.xml');
        $this->info('Готово.');

        return self::SUCCESS;
    }

    private function repairParents(string $table, bool $dry): int
    {
        $rows = DB::table($table)->whereIn('level', ['DIVISION', 'GROUP', 'CLASS'])->get(['id', 'code', 'level', 'parent_id']);
        $byCode = $rows->keyBy('code');
        $fixed = 0;

        foreach ($rows as $r) {
            $expectedParent = match ($r->level) {
                'GROUP' => explode('.', $r->code)[0],     // 59.2  → 59
                'CLASS' => substr($r->code, 0, 4),        // 59.12 → 59.1
                default => null,                          // розділ не виводиться з коду
            };
            if ($expectedParent === null || ! $byCode->has($expectedParent)) {
                continue;
            }
            $parentId = $byCode[$expectedParent]->id;
            if ((int) $r->parent_id === (int) $parentId) {
                continue;
            }
            $this->warn("  $table {$r->code}: parent_id {$r->parent_id} → $parentId ($expectedParent)");
            if (! $dry) {
                DB::table($table)->where('id', $r->id)->update(['parent_id' => $parentId, 'updated_at' => now()]);
            }
            $fixed++;
        }

        return $fixed;
    }
}
