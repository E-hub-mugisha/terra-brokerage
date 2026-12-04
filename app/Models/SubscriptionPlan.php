<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean', 'price' => 'decimal:2'];

    public const AUDIENCES = ['partner' => 'Independent partners', 'agent' => 'Independent agents', 'both' => 'Partners & agents'];

    public function subscriptions() { return $this->hasMany(Subscription::class); }

    /** Plans an operator of the given audience (partner|agent) may subscribe to. */
    public function scopeForAudience($q, ?string $audience) { return $q->whereIn('audience', [$audience, 'both']); }

    public function scopeAvailable($q) { return $q->where('is_active', true); }

    public function featureList(): array { return array_filter(array_map('trim', explode("\n", (string) $this->features))); }
}
