<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Переписує внутрішні посилання в текстах класифікатора (автолінковка
 * при імпорті давала /code/..., /catalog/kved/F тощо) на канонічні URL
 * у стандарті поточної сторінки. Посилання на неіснуючі коди → простий текст.
 */
final class CodeLinks
{
    public static function canonicalize(?string $html, string $standard): string
    {
        if ($html === null || $html === '' || ! str_contains($html, '<a')) {
            return (string) $html;
        }
        $codes = self::codes($standard);

        return preg_replace_callback(
            '#<a\s+href="(?:https?://[^"/]*kved\.biz\.ua)?/(?:code|catalog)/(?:kved|nace)/(?:section-)?([^"]+)"[^>]*>(.*?)</a>#iu',
            function (array $m) use ($standard, $codes) {
                $code = strtoupper(str_replace('-', '.', basename($m[1])));
                if (! isset($codes[$code])) {
                    return $m[2];
                }
                $url = CatalogUrl::for($standard, $code);

                return $url ? '<a href="' . e($url) . '">' . $m[2] . '</a>' : $m[2];
            },
            $html
        );
    }

    /** @return array<string, true> */
    private static function codes(string $standard): array
    {
        static $memo = [];
        $table = $standard === 'nace' ? 'nace_2027' : 'kved_2010';

        return $memo[$table] ??= Cache::remember("codes:$table", now()->addDay(), fn () => array_fill_keys(DB::table($table)->pluck('code')->all(), true));
    }
}
