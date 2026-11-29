<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $guarded = ['id'];

    public const STATUSES = ['new', 'contacted', 'qualified', 'negotiation', 'won', 'lost'];
    public const SOURCES = ['website', 'inquiry', 'referral', 'walk_in', 'social_media', 'phone_call', 'partner'];

    protected $casts = ['next_follow_up' => 'date', 'budget' => 'decimal:2'];

    public function property() { return $this->belongsTo(Property::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function partner() { return $this->belongsTo(User::class, 'partner_id'); }
    public function referrer() { return $this->belongsTo(User::class, 'referred_by'); }
    public function activities() { return $this->hasMany(LeadActivity::class)->latest(); }

    /** Can this user work the lead (view, log activity, move on the board)? */
    public function canBeManagedBy(User $user): bool
    {
        return $user->isAdmin()
            || $this->assigned_to === $user->id
            || ($user->isPartner() && $this->partner_id === $user->id);
    }

    public function scopeManageableBy($q, User $user)
    {
        return match (true) {
            $user->isAdmin() => $q,
            $user->isPartner() => $q->where('partner_id', $user->id),
            default => $q->where('assigned_to', $user->id),
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->next_follow_up?->isPast() && ! $this->next_follow_up->isToday() && ! in_array($this->status, ['won', 'lost']);
    }

    public function scopeFilter($q, array $f)
    {
        return $q->when($f['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($f['source'] ?? null, fn ($q, $v) => $q->where('source', $v))
            ->when($f['q'] ?? null, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")->orWhere('email', 'like', "%$v%")));
    }
}
