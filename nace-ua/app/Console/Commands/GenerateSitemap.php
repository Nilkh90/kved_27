<?php

namespace App\Console\Commands;

use App\Support\SitemapBuilder;
use Illuminate\Console\Command;

class GenerateSitemap extends Command
{
    protected $signature = 'app:generate-sitemap';

    protected $description = 'Generate public/sitemap.xml (served statically by nginx)';

    public function handle(): int
    {
        $path = public_path('sitemap.xml');
        $sitemap = SitemapBuilder::build();
        $sitemap->writeToFile($path);

        $this->info('Sitemap: ' . count($sitemap->getTags()) . " URL → {$path}");

        return self::SUCCESS;
    }
}
