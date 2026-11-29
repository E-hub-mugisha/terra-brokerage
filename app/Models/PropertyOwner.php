<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyOwner extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_contacted_at' => 'date'];

    public function properties() { return $this->hasMany(Property::class, 'owner_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeSearch($q, ?string $s)
    {
        return $q->when($s, fn ($q) => $q->where(fn ($w) => $w->where('full_name', 'like', "%$s%")
            ->orWhere('phone', 'like', "%$s%")->orWhere('email', 'like', "%$s%")->orWhere('national_id', 'like', "%$s%")));
    }
}
