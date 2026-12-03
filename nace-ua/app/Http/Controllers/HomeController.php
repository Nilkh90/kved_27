<?php

namespace App\Http\Controllers;

use App\Models\Kved2010;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /** Поширені коди ФОП — для швидкої навігації та внутрішньої перелінковки */
    private const POPULAR = ['62.01', '47.91', '73.11', '63.11', '47.19', '46.90', '85.59', '96.02', '49.41', '68.20', '74.10', '56.10'];

    public function index(): View
    {
        $popular = Cache::remember('home:popular', now()->addDay(), function () {
            $rows = Kved2010::where('level', 'CLASS')->whereIn('code', self::POPULAR)->get(['code', 'title'])->keyBy('code');

            return collect(self::POPULAR)->filter(fn ($c) => $rows->has($c))
                ->map(fn ($c) => ['code' => $c, 'title' => trim($rows[$c]->title)])->values()->all();
        });

        return view('pages.home', [
            'popular' => $popular,
            'canonical' => route('home'),
        ]);
    }
}
