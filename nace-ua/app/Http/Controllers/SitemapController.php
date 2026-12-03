<?php

namespace App\Http\Controllers;

use App\Support\SitemapBuilder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.xml', now()->addHours(24), fn (): string => SitemapBuilder::build()->render());

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
