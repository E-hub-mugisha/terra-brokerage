<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyOwner extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_contacted_at' => 'date'];

    public function properties() { return $this->hasMany(Property::class, 'owner_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    /** Public URL of the owner's photo, or null when none was uploaded. */
    public function getPhotoUrlAttribute(): ?string
    {
        return upload_url($this->photo);
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', (string) $this->full_name))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    }

    public function scopeSearch($q, ?string $s)
    {
        return $q->when($s, fn ($q) => $q->where(fn ($w) => $w->where('full_name', 'like', "%$s%")
            ->orWhere('phone', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('national_id', 'like', "%$s%")));
    }
}
