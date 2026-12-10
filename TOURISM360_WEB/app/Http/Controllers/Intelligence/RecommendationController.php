<?php

namespace App\Http\Controllers\Intelligence;

use App\Http\Controllers\Controller;
use App\Models\Destination;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RecommendationController extends Controller
{
    public function __invoke(Request $request): View
    {
        $catalog = Destination::query()->where('status', 'published');
        $categoryLabels = (clone $catalog)->selectRaw('category, MIN(category_en) as category_en')
            ->groupBy('category')->orderBy('category')->get()->mapWithKeys(fn ($row): array => [
                $row->category => app()->isLocale('en') && filled($row->category_en) ? $row->category_en : $row->category,
            ]);
        $provinceLabels = (clone $catalog)->selectRaw('province, MIN(province_en) as province_en')
            ->groupBy('province')->orderBy('province')->get()->mapWithKeys(fn ($row): array => [
                $row->province => app()->isLocale('en') && filled($row->province_en) ? $row->province_en : $row->province,
            ]);
        $categories = $categoryLabels->keys();
        $provinces = $provinceLabels->keys();
        $categoryInput = $request->query('category');
        $provinceInput = $request->query('province');
        $category = is_string($categoryInput) && $categories->containsStrict($categoryInput) ? $categoryInput : '';
        $province = is_string($provinceInput) && $provinces->containsStrict($provinceInput) ? $provinceInput : '';

        if ($category !== '' || $province !== '') {
            $catalog->orderByRaw(
                '(CASE WHEN category = ? THEN 2 ELSE 0 END + CASE WHEN province = ? THEN 1 ELSE 0 END) DESC',
                [$category, $province],
            );
        }

        $suggestions = $catalog->orderByRaw(app()->isLocale('en') ? 'COALESCE(name_en, name)' : 'name')->limit(6)->get();

        return view('intelligence.recommendations.index', compact('suggestions', 'categories', 'provinces', 'categoryLabels', 'provinceLabels', 'category', 'province'));
    }
}
