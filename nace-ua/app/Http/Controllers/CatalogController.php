<?php

namespace App\Http\Controllers;

use App\Models\Kved2010;
use App\Models\Nace2027;
use App\Services\MappingService;
use App\Support\CatalogUrl;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CatalogController extends Controller
{
    private function getModel(string $standard): string
    {
        return $standard === 'nace' ? Nace2027::class : Kved2010::class;
    }

    /**
     * 301 на канонічну адресу, якщо запит прийшов на іншу форму URL
     * (крапки замість дефісів, верхній регістр секції тощо).
     */
    private function canonicalRedirect(string $standard, string $code): ?RedirectResponse
    {
        $canonical = CatalogUrl::for($standard, $code);
        if ($canonical && rtrim(request()->url(), '/') !== rtrim($canonical, '/')) {
            return redirect()->to($canonical, 301);
        }

        return null;
    }

    public function index(string $standard): View
    {
        $model = $this->getModel($standard);
        $sections = $model::where('level', 'SECTION')->orderBy('code')->get();

        return view('pages.catalog', [
            'standard' => $standard,
            'sections' => $sections,
            'canonical' => route('catalog.index', ['standard' => $standard]),
        ]);
    }

    public function indexDefault(): RedirectResponse
    {
        return redirect()->route('catalog.index', ['standard' => 'kved'], 301);
    }

    public function section(string $standard, string $code): View|RedirectResponse
    {
        if ($r = $this->canonicalRedirect($standard, $code)) {
            return $r;
        }
        $model = $this->getModel($standard);
        $section = $model::where('level', 'SECTION')->where('code', strtoupper($code))->firstOrFail();

        return $this->listView($standard, $section, 'section', 'division');
    }

    public function division(string $standard, string $division_code): View|RedirectResponse
    {
        $model = $this->getModel($standard);
        $division = $model::where('level', 'DIVISION')
            ->where('code', $division_code)
            ->with('parent')
            ->firstOrFail();

        return $this->listView($standard, $division, 'division', 'group');
    }

    public function group(string $standard, string $division_code, string $group_code): View|RedirectResponse
    {
        $model = $this->getModel($standard);
        $code = str_replace('-', '.', $group_code);

        $group = $model::where('level', 'GROUP')->where('code', $code)->with('parent')->firstOrFail();

        // Невірний розділ у шляху (/nace/60/59-2) → 301 на канонічну адресу коду
        if ($r = $this->canonicalRedirect($standard, $code)) {
            return $r;
        }

        return $this->listView($standard, $group, 'group', 'class');
    }

    public function class(string $standard, string $division_code, string $group_code, string $class_code): View|RedirectResponse
    {
        $model = $this->getModel($standard);
        $groupCode = str_replace('-', '.', $group_code);
        $code = str_replace('-', '.', $class_code);

        $class = $model::where('level', 'CLASS')->where('code', $code)->with('parent.parent')->firstOrFail();

        // Невірні розділ/група у шляху (/nace/60/60-3/59-12) → 301 на канонічну адресу коду
        if ($r = $this->canonicalRedirect($standard, $code)) {
            return $r;
        }

        return $this->classView($standard, $class);
    }

    /**
     * Короткі адреси (/catalog/kved/47.11, /catalog/kved/G) → 301 на канонічну.
     */
    public function showByCode(string $standard, string $code): RedirectResponse
    {
        $model = $this->getModel($standard);
        $item = $model::where('code', strtoupper(str_replace('-', '.', $code)))->first();

        if (! $item) {
            // Код може існувати в іншому стандарті
            $other = $standard === 'nace' ? 'kved' : 'nace';
            $item = $this->getModel($other)::where('code', strtoupper(str_replace('-', '.', $code)))->firstOrFail();
            $standard = $other;
        }

        return redirect()->to(CatalogUrl::for($standard, $item->code), 301);
    }

    private function listView(string $standard, $item, string $level, string $childLevel): View
    {
        $children = $item->children()->orderBy('code')->get();

        return view('pages.catalog.item', [
            'standard' => $standard,
            'item' => $item,
            'children' => $children,
            'level' => $level,
            'childLevel' => $childLevel,
            'breadcrumbs' => $this->getBreadcrumbs($item, $standard),
            'canonical' => CatalogUrl::for($standard, $item->code),
        ]);
    }

    private function classView(string $standard, $class): View
    {
        $service = app(MappingService::class);
        $mappings = $standard === 'nace' ? $service->kvedFor($class) : $service->naceFor($class);

        // Той самий номер в іншому класифікаторі, якщо він не є відповідником:
        // 47.91 у КВЕД-2010 і 47.91 у NACE 2.1-UA — різна діяльність.
        $twin = null;
        if (! in_array($class->code, array_column($mappings, 'code'), true)) {
            $twin = $this->getModel($standard === 'nace' ? 'kved' : 'nace')::where('level', 'CLASS')
                ->where('code', $class->code)->first(['code', 'title']);
        }

        return view('pages.code-detail', [
            'standard' => $standard,
            'code' => $class,
            'twin' => $twin,
            'mappings' => $mappings,
            'isAutomatic' => MappingService::isAutomatic($mappings),
            'breadcrumbs' => $this->getBreadcrumbs($class, $standard),
            'canonical' => CatalogUrl::for($standard, $class->code),
        ]);
    }

    private function getBreadcrumbs($item, string $standard): array
    {
        $breadcrumbs = [];
        $current = $item;
        while ($current) {
            array_unshift($breadcrumbs, [
                'title' => $current->code . ($current->level === 'SECTION' ? ' — ' . $current->title : ''),
                'route' => CatalogUrl::for($standard, $current->code),
                'active' => $current->id === $item->id,
            ]);
            $current = $current->parent;
        }

        array_unshift($breadcrumbs, [
            'title' => $standard === 'nace' ? 'NACE 2.1-UA' : 'КВЕД-2010',
            'route' => route('catalog.index', ['standard' => $standard]),
            'active' => false,
        ]);

        return $breadcrumbs;
    }
}
