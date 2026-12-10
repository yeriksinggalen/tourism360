<?php

namespace App\Http\Controllers;

use App\Models\Destination;
use App\Models\DestinationNotice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicDestinationController extends Controller
{
    public function home(): View
    {
        $destinations = Destination::query()
            ->where('status', 'published')
            ->orderBy('id')
            ->limit(3)
            ->get();

        $categoryRows = DB::table('destinations')->where('status', 'published')
            ->selectRaw('category, MIN(category_en) as category_en, count(*) as total')
            ->groupBy('category')->orderBy('category')->get();
        $categories = $categoryRows->mapWithKeys(fn ($row): array => [$row->category => $row->total]);
        $categoryLabels = $categoryRows->mapWithKeys(fn ($row): array => [
            $row->category => app()->isLocale('en') && filled($row->category_en) ? $row->category_en : $row->category,
        ]);

        return view('tourism.home', compact('destinations', 'categories', 'categoryLabels'));
    }

    public function index(Request $request): View
    {
        $searchInput = $request->query('q');
        $categoryInput = $request->query('category');
        $provinceInput = $request->query('province');
        $search = is_string($searchInput) ? mb_substr(trim($searchInput), 0, 100) : '';
        $category = is_string($categoryInput) ? mb_substr(trim($categoryInput), 0, 100) : '';
        $province = is_string($provinceInput) ? mb_substr(trim($provinceInput), 0, 100) : '';

        $published = Destination::query()->where('status', 'published');
        $categoryLabels = (clone $published)->selectRaw('category, MIN(category_en) as category_en')
            ->groupBy('category')->orderBy('category')->get()->mapWithKeys(fn ($row): array => [
                $row->category => app()->isLocale('en') && filled($row->category_en) ? $row->category_en : $row->category,
            ]);
        $provinceLabels = (clone $published)->selectRaw('province, MIN(province_en) as province_en')
            ->groupBy('province')->orderBy('province')->get()->mapWithKeys(fn ($row): array => [
                $row->province => app()->isLocale('en') && filled($row->province_en) ? $row->province_en : $row->province,
            ]);
        $categories = $categoryLabels->keys();
        $provinces = $provinceLabels->keys();

        if ($search !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
            $published->where(function ($query) use ($pattern): void {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("COALESCE(name_en, '') LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("province LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("COALESCE(province_en, '') LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("category LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("COALESCE(category_en, '') LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("regency LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("COALESCE(regency_en, '') LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        if ($category !== '') {
            $published->where('category', $category);
        }
        if ($province !== '') {
            $published->where('province', $province);
        }

        $destinations = $published
            ->orderByRaw(app()->isLocale('en') ? 'COALESCE(name_en, name)' : 'name')
            ->paginate(9)->withQueryString();

        return view('tourism.index', compact('destinations', 'categories', 'provinces', 'categoryLabels', 'provinceLabels', 'search', 'category', 'province'));
    }

    public function show(Destination $destination): View
    {
        abort_unless($destination->status === 'published', 404);

        $tours = DB::table('virtual_tours')->where('destination_id', $destination->id)
            ->where('panorama_url', 'like', 'https://%')->orderBy('title')->get(['title', 'panorama_url']);
        $notices = DestinationNotice::query()->where('destination_id', $destination->id)
            ->where('is_published', true)->where('starts_at', '<=', now('UTC'))
            ->where('ends_at', '>', now('UTC'))
            ->orderByRaw("CASE severity WHEN 'critical' THEN 0 WHEN 'caution' THEN 1 ELSE 2 END")
            ->orderByDesc('starts_at')->get();
        $hasService = config('tourism.reservation_simulation') && DB::table('products')
            ->join('service_slots', 'service_slots.product_id', '=', 'products.id')
            ->where('products.destination_id', $destination->id)->where('products.active', true)
            ->where('service_slots.start_at', '>', now())->exists();

        return view('tourism.show', compact('destination', 'tours', 'notices', 'hasService'));
    }
}
