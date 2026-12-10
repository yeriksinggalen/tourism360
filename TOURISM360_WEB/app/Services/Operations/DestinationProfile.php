<?php

namespace App\Services\Operations;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DestinationProfile
{
    public const STATUSES = ['draft' => 'Draf', 'published' => 'Terbit', 'archived' => 'Diarsipkan'];

    /** @return array<string, mixed> */
    public static function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'province' => ['required', 'string', 'max:80'],
            'regency' => ['nullable', 'string', 'max:160'],
            'official_url' => ['nullable', 'url:https', 'max:2048'],
            'timezone' => ['nullable', Rule::in(['Asia/Jakarta', 'Asia/Pontianak', 'Asia/Makassar', 'Asia/Jayapura'])],
            'lat' => ['required', 'numeric', 'between:-90,90', 'decimal:0,6'],
            'lng' => ['required', 'numeric', 'between:-180,180', 'decimal:0,6'],
            'capacity' => ['required', 'integer', 'between:0,1000000'],
            'description' => ['required', 'string', 'max:6000'],
            'visit_notes' => ['nullable', 'string', 'max:4000'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'category_en' => ['nullable', 'string', 'max:80'],
            'province_en' => ['nullable', 'string', 'max:80'],
            'regency_en' => ['nullable', 'string', 'max:160'],
            'description_en' => ['nullable', 'string', 'max:6000'],
            'visit_notes_en' => ['nullable', 'string', 'max:4000'],
            'source_verified_at' => ['nullable', 'date'],
            'travel_references' => ['sometimes', 'array', 'max:8'],
            'travel_references.*' => ['array:label,url,kind'],
            'travel_references.*.label' => ['nullable', 'required_with:travel_references.*.url', 'string', 'max:120'],
            'travel_references.*.url' => ['nullable', 'required_with:travel_references.*.label', 'url:https', 'max:2048'],
            'travel_references.*.kind' => ['nullable', Rule::in(['official', 'stays', 'activities', 'reviews', 'general'])],
            'transport_options' => ['sometimes', 'array', 'max:8'],
            'transport_options.*' => ['array:label,label_en,details,details_en,source_label,source_label_en,source_url'],
            'transport_options.*.label' => ['nullable', 'required_with:transport_options.*.details', 'string', 'max:120'],
            'transport_options.*.label_en' => ['nullable', 'string', 'max:120'],
            'transport_options.*.details' => ['nullable', 'required_with:transport_options.*.label', 'string', 'max:1200'],
            'transport_options.*.details_en' => ['nullable', 'string', 'max:1200'],
            'transport_options.*.source_label' => ['nullable', 'required_with:transport_options.*.source_url', 'string', 'max:120'],
            'transport_options.*.source_label_en' => ['nullable', 'string', 'max:120'],
            'transport_options.*.source_url' => ['nullable', 'required_with:transport_options.*.source_label', 'url:https', 'max:2048'],
            'accommodation_areas' => ['sometimes', 'array', 'max:8'],
            'accommodation_areas.*' => ['array:label,label_en,details,details_en,provider_label,provider_label_en,provider_url'],
            'accommodation_areas.*.label' => ['nullable', 'required_with:accommodation_areas.*.details', 'string', 'max:120'],
            'accommodation_areas.*.label_en' => ['nullable', 'string', 'max:120'],
            'accommodation_areas.*.details' => ['nullable', 'required_with:accommodation_areas.*.label', 'string', 'max:1200'],
            'accommodation_areas.*.details_en' => ['nullable', 'string', 'max:1200'],
            'accommodation_areas.*.provider_label' => ['nullable', 'required_with:accommodation_areas.*.provider_url', 'string', 'max:120'],
            'accommodation_areas.*.provider_label_en' => ['nullable', 'string', 'max:120'],
            'accommodation_areas.*.provider_url' => ['nullable', 'required_with:accommodation_areas.*.provider_label', 'url:https', 'max:2048'],
            'status' => ['required', Rule::in(array_keys(self::STATUSES))],
        ]);

        if (isset($data['travel_references'])) {
            $data['travel_references'] = array_values(array_filter(
                $data['travel_references'],
                fn (array $reference): bool => filled($reference['url'] ?? null),
            ));
        }

        foreach (['transport_options' => 'label', 'accommodation_areas' => 'label'] as $field => $requiredField) {
            if (isset($data[$field])) {
                $data[$field] = array_values(array_filter(
                    $data[$field],
                    fn (array $entry): bool => filled($entry[$requiredField] ?? null),
                ));
            }
        }

        return $data;
    }
}
