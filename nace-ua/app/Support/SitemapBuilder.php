<?php

namespace App\Support;

use App\Models\Kved2010;
use App\Models\Nace2027;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

/**
 * Єдине джерело sitemap: лише канонічні URL (200), без редиректів.
 * Використовується командою app:generate-sitemap (статичний public/sitemap.xml,
 * який віддає nginx) і SitemapController (запасний варіант).
 */
final class SitemapBuilder
{
    public static function build(): Sitemap
    {
        $sitemap = Sitemap::create()
            ->add(Url::create(route('home')))
            ->add(Url::create(route('info')));

        foreach (['kved' => Kved2010::class, 'nace' => Nace2027::class] as $standard => $model) {
            $sitemap->add(Url::create(route('catalog.index', ['standard' => $standard])));

            $model::query()
                ->whereIn('level', ['SECTION', 'DIVISION', 'GROUP', 'CLASS'])
                ->orderBy('code')
                ->get(['code', 'updated_at'])
                ->each(function ($item) use ($sitemap, $standard) {
                    $url = CatalogUrl::for($standard, $item->code);
                    if ($url) {
                        $tag = Url::create($url);
                        if ($item->updated_at) {
                            $tag->setLastModificationDate($item->updated_at);
                        }
                        $sitemap->add($tag);
                    }
                });
        }

        return $sitemap;
    }
}
