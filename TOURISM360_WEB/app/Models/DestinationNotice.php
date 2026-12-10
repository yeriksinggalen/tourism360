<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;

class DestinationNotice extends Model
{
    protected $fillable = [
        'destination_id', 'user_id', 'title', 'title_en', 'category', 'severity', 'message', 'message_en',
        'source_label', 'source_url', 'starts_at', 'ends_at', 'is_published',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'is_published' => 'boolean',
        ];
    }

    public function localized(string $field): string
    {
        $value = App::isLocale('en') ? $this->getAttribute($field.'_en') : null;

        return filled($value) ? (string) $value : (string) $this->getAttribute($field);
    }
}
