<?php

namespace App\Services;

use App\Models\Kved2010;
use App\Models\Nace2027;
use App\Models\TransitionMapping;
use Illuminate\Support\Facades\Cache;

/**
 * Таблиця відповідності КВЕД-2010 ↔ NACE 2.1-UA (офіційна, Держстат).
 */
class MappingService
{
    /**
     * Відповідники NACE 2.1-UA для класу КВЕД-2010.
     *
     * @return array<int, array{code:string,title:string,url:string,type:string,note:?string}>
     */
    public function naceFor(Kved2010 $kved): array
    {
        return Cache::remember("map:kved:{$kved->id}", now()->addDay(), function () use ($kved) {
            return TransitionMapping::where('old_kved_id', $kved->id)
                ->join('nace_2027 as n', 'n.id', '=', 'transition_mapping.new_nace_id')
                ->orderBy('n.code')
                ->get(['n.id', 'n.code', 'n.title', 'transition_mapping.transition_type', 'transition_mapping.transition_comment'])
                ->map(fn ($r) => [
                    'code' => $r->code,
                    'title' => $r->title,
                    'url' => self::classUrl('nace', $r->code),
                    'type' => $r->transition_type,
                    'note' => $r->transition_comment,
                ])->all();
        });
    }

    /**
     * Відповідники КВЕД-2010 для класу NACE 2.1-UA.
     *
     * @return array<int, array{code:string,title:string,url:string,type:string,note:?string}>
     */
    public function kvedFor(Nace2027 $nace): array
    {
        return Cache::remember("map:nace:{$nace->id}", now()->addDay(), function () use ($nace) {
            return TransitionMapping::where('new_nace_id', $nace->id)
                ->join('kved_2010 as k', 'k.id', '=', 'transition_mapping.old_kved_id')
                ->orderBy('k.code')
                ->get(['k.id', 'k.code', 'k.title', 'transition_mapping.transition_type', 'transition_mapping.transition_comment'])
                ->map(fn ($r) => [
                    'code' => $r->code,
                    'title' => $r->title,
                    'url' => self::classUrl('kved', $r->code),
                    'type' => $r->transition_type,
                    'note' => $r->transition_comment,
                ])->all();
        });
    }

    /**
     * Канонічний URL класу: /catalog/{standard}/47/47-1/47-11
     */
    public static function classUrl(string $standard, string $code): string
    {
        return \App\Support\CatalogUrl::for($standard, $code) ?? route('catalog.index', ['standard' => $standard]);
    }

    /**
     * Чи відбудеться перекодування автоматично (1:1 або n:1 за всіма рядками).
     */
    public static function isAutomatic(array $mappings): bool
    {
        if ($mappings === []) {
            return false;
        }
        foreach ($mappings as $m) {
            if (! in_array($m['type'], ['1:1', 'n:1'], true)) {
                return false;
            }
        }

        return true;
    }
}
