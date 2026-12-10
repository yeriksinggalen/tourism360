<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

class Destination extends Model
{
    protected $fillable = [
        'name', 'slug', 'category', 'province', 'lat', 'lng', 'capacity', 'description', 'status',
        'regency', 'timezone', 'official_url', 'visit_notes', 'travel_references',
        'name_en', 'category_en', 'province_en', 'regency_en', 'description_en', 'visit_notes_en', 'source_verified_at',
        'transport_options', 'accommodation_areas',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'lat' => 'decimal:6',
            'lng' => 'decimal:6',
            'capacity' => 'integer',
            'travel_references' => 'array',
            'transport_options' => 'array',
            'accommodation_areas' => 'array',
            'source_verified_at' => 'date',
        ];
    }

    public function localized(string $field): string
    {
        $value = App::isLocale('en') ? $this->getAttribute($field.'_en') : null;

        return filled($value) ? (string) $value : (string) $this->getAttribute($field);
    }

    /** @param array<string, mixed> $entry */
    public function localizedGuideEntry(array $entry, string $field): string
    {
        $english = App::isLocale('en') ? ($entry[$field.'_en'] ?? null) : null;

        return filled($english) ? (string) $english : (string) ($entry[$field] ?? '');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
