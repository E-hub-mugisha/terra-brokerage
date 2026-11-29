<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SavedSearch extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['filters' => 'array', 'last_checked_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }

    public function listings()
    {
        return Property::published()->filter($this->filters ?? []);
    }

    public function matchesCount(): int
    {
        return $this->listings()->count();
    }

    /** Listings published since the client last opened this search. */
    public function newMatchesCount(): int
    {
        return $this->listings()->where('approved_at', '>', $this->last_checked_at ?? $this->created_at)->count();
    }

    public function getSummaryAttribute(): string
    {
        $f = $this->filters ?? [];
        $parts = array_filter([
            isset($f['purpose']) && $f['purpose'] ? ($f['purpose'] === 'rent' ? 'For rent' : 'For sale') : null,
            isset($f['type']) && $f['type'] ? label($f['type']) : null,
            $f['district'] ?? null,
            ! empty($f['bedrooms']) ? $f['bedrooms'].'+ bd' : null,
            ! empty($f['max_price']) ? '≤ '.short_money($f['max_price']) : null,
            ! empty($f['q']) ? '“'.$f['q'].'”' : null,
        ]);

        return $parts ? implode(' · ', $parts) : 'All listings';
    }
}
