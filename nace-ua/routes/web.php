<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CodeController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InfoController;
use App\Http\Controllers\LegacyRedirectController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Старі HTML-файли КВЕД (вгорі для пріоритету)
Route::get('/{any}', [LegacyRedirectController::class, 'kvedHtml'])->where('any', '.*KVED10_.*\.html$');

// Публічні сторінки
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/catalog', [CatalogController::class, 'indexDefault'])->name('catalog');

Route::prefix('catalog/{standard}')->where(['standard' => 'kved|nace'])->group(function () {
    Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
    Route::get('/section-{code}', [CatalogController::class, 'section'])->name('catalog.section');
    Route::get('/{division_code}', [CatalogController::class, 'division'])->name('catalog.division')->where('division_code', '[0-9]+');
    Route::get('/{division_code}/{group_code}', [CatalogController::class, 'group'])->name('catalog.group');
    Route::get('/{division_code}/{group_code}/{class_code}', [CatalogController::class, 'class'])->name('catalog.class');

    // Короткі адреси (47.11, G) → 301 на канонічну сторінку
    Route::get('/{code}', [CatalogController::class, 'showByCode'])->name('catalog.show_by_code')->where('code', '.*');
});

// Старі URL без префікса стандарту (за замовчуванням kved) → 301
Route::get('/catalog/{code}/{p1?}/{p2?}', [LegacyRedirectController::class, 'catalogWithoutStandard'])->where(['code' => '[^/]+', 'p1' => '[^/]+', 'p2' => '[^/]+']);

// Старі дублі сторінок кодів → 301 на каталог
Route::get('/code/{standard}/{code}', [CodeController::class, 'show'])->name('code.show')->where('code', '.*');

Route::get('/info', [InfoController::class, 'index'])->name('info');

// Тематичні сторінки
Route::get('/kved-dlya-fop', [GuideController::class, 'fop'])->name('guide.fop');
Route::get('/tablytsya-vidpovidnosti', [GuideController::class, 'table'])->name('guide.table');
Route::get('/tablytsya-vidpovidnosti.csv', [GuideController::class, 'tableCsv'])->name('guide.table.csv');

// Sitemap
Route::get('/sitemap.xml', [SitemapController::class, 'index']);

// Адмін (basic auth middleware)
Route::middleware(['web', 'auth.admin'])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/import', [AdminController::class, 'import'])->name('admin.import');
    Route::get('/kved', [AdminController::class, 'kved'])->name('admin.kved');
    Route::get('/nace', [AdminController::class, 'nace'])->name('admin.nace');
    Route::get('/mappings', [AdminController::class, 'mappings'])->name('admin.mappings');
    Route::post('/run-import-kved', [AdminController::class, 'runImportKved'])->name('admin.run-import-kved');
});
