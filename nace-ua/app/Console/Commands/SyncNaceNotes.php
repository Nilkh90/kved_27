<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Пояснення «включає / також включає / не включає» до NACE 2.1-UA.
 *
 * Офіційних пояснень Держстат ще не оприлюднив, тому джерело — пояснювальні
 * примітки Євростату до NACE Rev. 2.1 (видання 2026 р.) в українському перекладі.
 * Файл: database/data/nace_notes_*.json, формат:
 *   { "source": {...}, "notes": { "47.21": {"desc": [..], "inc": [..], "also": [..], "exc": [..]}, ... } }
 * Пункт може містити вкладений перелік рядками «\n• …» / «\n  • …» — їх малює x-includes-excludes.
 * Посилання на коди («див. 47.25», «розділи 10 і 11», «секцію F») стають посиланнями на сторінки кодів.
 */
class SyncNaceNotes extends Command
{
    protected $signature = 'nace:sync-notes
        {--file=database/data/nace_notes_2026-12-18.json}
        {--dry-run : Лише показати, що зміниться}';

    protected $description = 'Оновити пояснення NACE 2.1-UA (включає / не включає) з перекладу приміток Євростату';

    /** @var array<string, true> */
    private array $codes = [];

    public function handle(): int
    {
        $path = base_path($this->option('file'));
        if (! is_file($path)) {
            $this->error("Файл не знайдено: $path");
            return self::FAILURE;
        }
        $data = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $notes = $data['notes'];
        $dry = (bool) $this->option('dry-run');

        $rows = DB::table('nace_2027')->get(['id', 'code', 'description', 'includes', 'includes_also', 'excludes'])->keyBy('code');
        $this->codes = array_fill_keys($rows->keys()->all(), true);

        $missing = array_diff(array_keys($this->codes), array_keys($notes));
        $unknown = array_diff(array_keys($notes), array_keys($this->codes));
        if ($missing || $unknown) {
            $this->error('Коди не збігаються з БД. Немає пояснень: ' . implode(', ', array_slice($missing, 0, 20))
                . '; зайві: ' . implode(', ', array_slice($unknown, 0, 20)));
            return self::FAILURE;
        }

        $updates = [];
        foreach ($notes as $code => $n) {
            $new = [
                'description' => $this->description($n['desc'] ?? []),
                'includes' => json_encode(array_map(fn ($s) => $this->linkify($s), $n['inc'] ?? []), JSON_UNESCAPED_UNICODE),
                'includes_also' => json_encode(array_map(fn ($s) => $this->linkify($s), $n['also'] ?? []), JSON_UNESCAPED_UNICODE),
                'excludes' => json_encode(array_map(fn ($s) => $this->linkify($s), $n['exc'] ?? []), JSON_UNESCAPED_UNICODE),
            ];
            $old = $rows[$code];
            $changed = (string) $old->description !== $new['description']
                || json_decode((string) $old->includes, true) !== json_decode($new['includes'], true)
                || json_decode((string) $old->includes_also, true) !== json_decode($new['includes_also'], true)
                || json_decode((string) $old->excludes, true) !== json_decode($new['excludes'], true);
            if ($changed) {
                $updates[$code] = $new;
            }
        }

        $this->info('Кодів у файлі: ' . count($notes) . ', до оновлення: ' . count($updates));
        if ($dry) {
            $sample = array_key_first($updates);
            if ($sample) {
                $this->line("Приклад $sample: " . mb_substr(json_encode($updates[$sample], JSON_UNESCAPED_UNICODE), 0, 600));
            }
            $this->info('Dry run: змін не внесено.');
            return self::SUCCESS;
        }

        DB::transaction(function () use ($updates) {
            foreach ($updates as $code => $u) {
                DB::table('nace_2027')->where('code', $code)->update($u + ['updated_at' => now()]);
            }
        });

        Cache::forget('sitemap.xml');
        $this->info('Готово.');

        return self::SUCCESS;
    }

    /** Абзаци опису → HTML; рядки «• …» усередині абзацу → список. */
    private function description(array $paragraphs): string
    {
        $html = '';
        foreach ($paragraphs as $p) {
            $lines = explode("\n", $p);
            $head = array_shift($lines);
            $html .= '<p style="margin:0 0 .6em">' . $this->linkify($head) . '</p>';
            if ($lines) {
                $html .= '<ul style="list-style:disc;padding-left:1.1rem;margin:0 0 .6em">';
                foreach ($lines as $l) {
                    $html .= '<li>' . $this->linkify(trim(preg_replace('/^\s*•\s*/u', '', $l))) . '</li>';
                }
                $html .= '</ul>';
            }
        }

        return $html;
    }

    /** Екранує текст і робить посилання з кодів, що існують у NACE 2.1-UA. */
    private function linkify(string $text): string
    {
        $s = htmlspecialchars($text, ENT_NOQUOTES, 'UTF-8');
        $a = fn (string $c) => isset($this->codes[$c]) ? '<a href="/code/nace/' . $c . '">' . $c . '</a>' : $c;

        // Групи й класи: 47.2, 47.25 (не частини чисел на кшталт 1.25 чи 10.5%).
        $s = preg_replace_callback('/(?<![\d.,])(\d{2}\.\d{1,2})(?![\d%]|\.\d|,\d)/u', fn ($m) => $a($m[1]), $s);

        // Розділи: «розділ 10», «розділи 10, 11 і 12», «розділах 10–12».
        $s = preg_replace_callback(
            '/(розділ\p{L}*\s+)((?:\d{2}(?![\d.])(?:\s*(?:,|і|й|та|або|–|-)\s*)?)+)/u',
            fn ($m) => $m[1] . preg_replace_callback('/\d{2}/', fn ($d) => $a($d[0]), $m[2]),
            $s
        );

        // Секції: «секцію F», «секції G та H».
        $s = preg_replace_callback(
            '/(секці\p{L}*\s+)([A-V](?:\s*(?:,|і|й|та|або|–)\s*[A-V])*)\b/u',
            fn ($m) => $m[1] . preg_replace_callback('/[A-V]/', fn ($d) => $a($d[0]), $m[2]),
            $s
        );

        return $s;
    }
}
