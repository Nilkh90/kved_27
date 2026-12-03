<?php

namespace App\Support;

/**
 * Канонічні URL каталогу без запитів до БД — за форматом коду:
 *   G      → /catalog/{standard}/section-g
 *   47     → /catalog/{standard}/47
 *   47.1   → /catalog/{standard}/47/47-1
 *   47.11  → /catalog/{standard}/47/47-1/47-11
 */
final class CatalogUrl
{
    public static function for(string $standard, string $code): ?string
    {
        $standard = $standard === 'nace' ? 'nace' : 'kved';
        $code = strtoupper(trim(str_replace('-', '.', $code)));

        if (preg_match('/^[A-V]$/', $code)) {
            return route('catalog.section', ['standard' => $standard, 'code' => strtolower($code)]);
        }
        if (preg_match('/^\d{2}$/', $code)) {
            return route('catalog.division', ['standard' => $standard, 'division_code' => $code]);
        }
        if (preg_match('/^(\d{2})\.(\d)$/', $code, $m)) {
            return route('catalog.group', ['standard' => $standard, 'division_code' => $m[1], 'group_code' => $m[1] . '-' . $m[2]]);
        }
        if (preg_match('/^(\d{2})\.(\d)(\d)$/', $code, $m)) {
            return route('catalog.class', [
                'standard' => $standard,
                'division_code' => $m[1],
                'group_code' => $m[1] . '-' . $m[2],
                'class_code' => $m[1] . '-' . $m[2] . $m[3],
            ]);
        }

        return null;
    }
}
