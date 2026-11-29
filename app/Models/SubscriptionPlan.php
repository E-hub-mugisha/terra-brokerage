<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2'];

    public function subscriptions() { return $this->hasMany(Subscription::class); }

    public function featureList(): array { return array_filter(array_map('trim', explode("\n", (string) $this->features))); }
}
