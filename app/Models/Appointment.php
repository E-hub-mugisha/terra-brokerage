<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['pending', 'confirmed', 'completed', 'cancelled'];

    protected $casts = ['scheduled_at' => 'datetime'];

    public function property() { return $this->belongsTo(Property::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
}
