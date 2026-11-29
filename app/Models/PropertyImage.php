<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PropertyImage extends Model
{
    protected $guarded = ['id'];

    public function property() { return $this->belongsTo(Property::class); }

    public function getUrlAttribute(): string { return str_starts_with($this->path, 'http') ? $this->path : asset('storage/'.$this->path); }
}
