<?php

namespace App\Http\Controllers;

use App\Support\CatalogUrl;
use Illuminate\Http\RedirectResponse;

/**
 * Постійні (301) редиректи зі старих адрес. Винесено з closures у web.php,
 * щоб працював route:cache.
 */
class LegacyRedirectController extends Controller
{
    /** /KVED10_47_11.html та подібні старі HTML-сторінки */
    public function kvedHtml(string $any): RedirectResponse
    {
        if (preg_match('/KVED10_([A-Z0-9_]+)\.html/i', $any, $m)) {
            $url = CatalogUrl::for('kved', str_replace('_', '.', $m[1]));
            if ($url) {
                return redirect()->to($url, 301);
            }
        }
        abort(404);
    }

    /** /catalog/47, /catalog/47/47-1, /catalog/47/47-1/47-11 (без стандарту) */
    public function catalogWithoutStandard(string $code, ?string $p1 = null, ?string $p2 = null): RedirectResponse
    {
        $url = CatalogUrl::for('kved', $p2 ?? $p1 ?? $code);
        abort_unless($url, 404);

        return redirect()->to($url, 301);
    }
}
