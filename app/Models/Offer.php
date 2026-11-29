<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Offer extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['pending', 'countered', 'accepted', 'rejected', 'withdrawn'];

    protected $casts = ['amount' => 'decimal:2', 'counter_amount' => 'decimal:2'];

    public function property() { return $this->belongsTo(Property::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
    public function transaction() { return $this->hasOne(Transaction::class); }
}
