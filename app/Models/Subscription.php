<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['starts_at' => 'date', 'ends_at' => 'date', 'amount' => 'decimal:2'];

    public function user() { return $this->belongsTo(User::class); }
    public function plan() { return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id'); }

    public function daysLeft(): int { return $this->ends_at ? max(0, (int) now()->startOfDay()->diffInDays($this->ends_at, false)) : 0; }

    public function activate(): void
    {
        $this->update(['status' => 'active', 'starts_at' => now(), 'ends_at' => now()->addDays($this->plan->duration_days)]);
        $this->user->update(['status' => 'active']);
    }
}
