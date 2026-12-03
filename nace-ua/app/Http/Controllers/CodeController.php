<?php

namespace App\Http\Controllers;

use App\Models\Kved2010;
use App\Models\Nace2027;
use App\Support\CatalogUrl;
use Illuminate\Http\RedirectResponse;

/**
 * Старі адреси /code/{standard}/{code} були дублями сторінок каталогу.
 * Тепер — постійний редирект на канонічну сторінку.
 */
class CodeController extends Controller
{
    public function show(string $standard, string $code): RedirectResponse
    {
        $standard = strtolower($standard) === 'nace' ? 'nace' : 'kved';
        $code = strtoupper(str_replace('-', '.', $code));

        $model = $standard === 'nace' ? Nace2027::class : Kved2010::class;
        if (! $model::where('code', $code)->exists()) {
            $standard = $standard === 'nace' ? 'kved' : 'nace';
            $model = $standard === 'nace' ? Nace2027::class : Kved2010::class;
            abort_unless($model::where('code', $code)->exists(), 404);
        }

        return redirect()->to(CatalogUrl::for($standard, $code), 301);
    }
}
