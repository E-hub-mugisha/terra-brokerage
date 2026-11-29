<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean'];

    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function transaction() { return $this->belongsTo(Transaction::class); }

    public function scopePublished($q) { return $q->where('is_published', true); }
}
