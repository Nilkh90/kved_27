<?php

namespace App\Support;

use App\Models\Kved2010;
use App\Models\Nace2027;
use Illuminate\Support\Carbon;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Єдине джерело sitemap: лише канонічні URL (200), без редиректів.
 * Використовується командою app:generate-sitemap (статичний public/sitemap.xml,
 * який віддає nginx) і SitemapController (запасний варіант).
 */
final class SitemapBuilder
{
    /**
     * Дата останньої зміни шаблону сторінок (однакова для всіх URL).
     * lastmod = max(updated_at запису, ця дата). Оновлювати при кожному
     * релізі, що змінює HTML усіх сторінок (title/H1/canonical/блоки).
     * 2026-12-03: офіційні назви, блок відповідності, canonical, 301.
     * 2026-12-18: нові title/H1, блок «для ФОП», пояснення NACE, нові сторінки.
     */
    public const TEMPLATE_UPDATED_AT = '2026-12-18T00:00:00+00:00';

    public static function build(): Sitemap
    {
        $floor = Carbon::parse(self::TEMPLATE_UPDATED_AT);

        $sitemap = Sitemap::create()
            ->add(Url::create(route('home'))->setLastModificationDate($floor))
            ->add(Url::create(route('info'))->setLastModificationDate($floor))
            ->add(Url::create(route('guide.table'))->setLastModificationDate($floor))
            ->add(Url::create(route('guide.fop'))->setLastModificationDate($floor));

        foreach (['kved' => Kved2010::class, 'nace' => Nace2027::class] as $standard => $model) {
            $sitemap->add(Url::create(route('catalog.index', ['standard' => $standard]))->setLastModificationDate($floor));

            $model::query()
                ->whereIn('level', ['SECTION', 'DIVISION', 'GROUP', 'CLASS'])
                ->orderBy('code')
                ->get(['code', 'updated_at'])
                ->each(function ($item) use ($sitemap, $standard, $floor) {
                    $url = CatalogUrl::for($standard, $item->code);
                    if ($url) {
                        $updated = $item->updated_at && $item->updated_at->gt($floor) ? $item->updated_at : $floor;
                        $sitemap->add(Url::create($url)->setLastModificationDate($updated));
                    }
                });
        }

        return $sitemap;
    }
}
