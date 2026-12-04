<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'agent', 'partner', 'client'];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_super_admin', 'is_independent', 'auto_publish', 'phone', 'avatar', 'status', 'partner_id', 'company_name',
        'license_no', 'specialization', 'location', 'bio', 'commission_rate', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    /** @var array|null */
    protected $ratingCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'commission_rate' => 'decimal:2',
            'is_super_admin' => 'boolean',
            'is_independent' => 'boolean',
            'auto_publish' => 'boolean',
        ];
    }

    // ---- Role helpers ----
    public function isAdmin(): bool { return $this->role === 'admin'; }
    public function isAgent(): bool { return $this->role === 'agent'; }
    public function isPartner(): bool { return $this->role === 'partner'; }
    public function isClient(): bool { return $this->role === 'client'; }

    /** The admin who controls everything: admin accounts, plans, settings, impersonation. */
    public function isSuperAdmin(): bool { return $this->isAdmin() && $this->is_super_admin; }

    /** Agent working under an independent partner (subcontractor). */
    public function isSubcontractor(): bool { return $this->isAgent() && $this->partner_id !== null; }

    /** Solo agent running their own business on a Terra subscription (not staff, no partner). */
    public function isIndependentAgent(): bool { return $this->isAgent() && $this->partner_id === null && $this->is_independent; }

    /** In-house Terra agent who receives leads from Terra. */
    public function isInHouseAgent(): bool { return $this->isAgent() && $this->partner_id === null && ! $this->is_independent; }

    /** Self-operating account that pays a subscription: independent partner or independent agent. */
    public function isOperator(): bool { return $this->isPartner() || $this->isIndependentAgent(); }

    /** Which plans this operator can buy. */
    public function planAudience(): ?string { return $this->isPartner() ? 'partner' : ($this->isIndependentAgent() ? 'agent' : null); }

    /** Operator whose listings go live immediately (super admin can revoke at any time). */
    public function canAutoPublish(): bool { return $this->isOperator() && $this->auto_publish && $this->status === 'active'; }

    /** Listings this operator owns (counts against the plan quota). */
    public function ownedProperties()
    {
        return $this->isPartner() ? $this->partnerProperties() : $this->agentProperties();
    }

    /** Plan listing quota for operators. */
    public function listingQuota(): array
    {
        $plan = $this->activeSubscription?->plan;

        return [
            'plan' => $plan?->name ?? 'No',
            'max' => $plan?->max_listings ?? 0,
            'used' => $this->ownedProperties()->whereIn('status', ['approved', 'pending'])->count(),
        ];
    }

    /** Route-name prefix for this user's room (admin, agent, partner, client). */
    public function roomPrefix(): string { return $this->role ?? 'client'; }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'admin' => 'admin.dashboard',
            'agent' => 'agent.dashboard',
            'partner' => 'partner.dashboard',
            default => 'client.dashboard',
        };
    }

    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            return str_starts_with($this->avatar, 'http') ? $this->avatar : asset('storage/'.$this->avatar);
        }

        return 'https://ui-avatars.com/api/?background=19265D&color=fff&name='.urlencode($this->name);
    }

    public function getInitialsAttribute(): string
    {
        return collect(explode(' ', $this->name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    }

    // ---- Relationships ----
    public function clientProfile() { return $this->hasOne(ClientProfile::class); }
    public function partner() { return $this->belongsTo(User::class, 'partner_id'); }
    public function subcontractors() { return $this->hasMany(User::class, 'partner_id'); }
    public function subscriptions() { return $this->hasMany(Subscription::class); }
    public function activeSubscription()
    {
        return $this->hasOne(Subscription::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('status', 'active'));
    }
    public function latestSubscription() { return $this->hasOne(Subscription::class)->latestOfMany(); }

    public function agentProperties() { return $this->hasMany(Property::class, 'agent_id'); }
    public function partnerProperties() { return $this->hasMany(Property::class, 'partner_id'); }
    public function savedProperties() { return $this->belongsToMany(Property::class, 'saved_properties')->withTimestamps(); }

    public function inquiries() { return $this->hasMany(Inquiry::class); }
    public function clientAppointments() { return $this->hasMany(Appointment::class, 'client_id'); }
    public function agentAppointments() { return $this->hasMany(Appointment::class, 'agent_id'); }
    public function clientOffers() { return $this->hasMany(Offer::class, 'client_id'); }
    public function agentOffers() { return $this->hasMany(Offer::class, 'agent_id'); }
    public function clientTransactions() { return $this->hasMany(Transaction::class, 'client_id'); }
    public function agentTransactions() { return $this->hasMany(Transaction::class, 'agent_id'); }
    public function partnerTransactions() { return $this->hasMany(Transaction::class, 'partner_id'); }
    public function assignedLeads() { return $this->hasMany(Lead::class, 'assigned_to'); }
    public function commissions() { return $this->hasMany(Commission::class); }
    public function savedSearches() { return $this->hasMany(SavedSearch::class); }
    public function reviewsReceived() { return $this->hasMany(Review::class, "agent_id"); }
    public function reviewsGiven() { return $this->hasMany(Review::class, "client_id"); }

    /** Average published rating (1–5) and count, cached per request. */
    public function ratingSummary(): array
    {
        return $this->ratingCache ??= (function () {
            $row = $this->reviewsReceived()->published()->selectRaw("AVG(rating) avg, COUNT(*) total")->first();

            return ["avg" => $row->total ? round((float) $row->avg, 1) : null, "count" => (int) $row->total];
        })();
    }

    public function unreadMessagesCount(): int
    {
        return Message::whereNull("read_at")->where("user_id", "!=", $this->id)
            ->whereHas("conversation", fn ($q) => $q->for($this))->count();
    }

    public function scopeRole($q, string $role) { return $q->where('role', $role); }
    public function scopeActive($q) { return $q->where('status', 'active'); }
    /** Terra staff agents (exclude subcontractors and independent agents). */
    public function scopeInHouseAgents($q) { return $q->where('role', 'agent')->whereNull('partner_id')->where('is_independent', false); }

    public function hasSaved(Property $property): bool
    {
        return $this->savedProperties()->whereKey($property->id)->exists();
    }
}
