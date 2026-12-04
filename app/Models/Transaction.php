<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Transaction extends Model
{
    public const STATUSES = ['initiated', 'documentation', 'payment_pending', 'completed', 'cancelled'];

    protected $guarded = ['id'];

    protected $casts = [
        'closed_at' => 'datetime',
        'amount' => 'decimal:2',
        'commission_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::creating(function (Transaction $t) {
            $t->reference ??= 'TRX-'.now()->format('ym').'-'.strtoupper(Str::random(5));
            $t->commission_amount = round($t->amount * $t->commission_rate / 100, 2);
        });
    }

    public function property() { return $this->belongsTo(Property::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
    public function partner() { return $this->belongsTo(User::class, 'partner_id'); }
    public function offer() { return $this->belongsTo(Offer::class); }
    public function updates() { return $this->hasMany(TransactionUpdate::class)->latest(); }
    public function commissions() { return $this->hasMany(Commission::class); }
    public function documents() { return $this->hasMany(TransactionDocument::class)->latest(); }
    public function review() { return $this->hasOne(Review::class); }

    public function hasParty(User $user): bool
    {
        return $user->isAdmin() || in_array($user->id, [$this->client_id, $this->agent_id, $this->partner_id], true);
    }

    /** Everyone involved in the deal except $except (for notifications). */
    public function parties(?User $except = null)
    {
        return User::whereIn("id", array_filter([$this->client_id, $this->agent_id, $this->partner_id]))
            ->when($except, fn ($q) => $q->whereKeyNot($except->id))->get();
    }

    public function stepIndex(): int
    {
        return array_search($this->status, self::STATUSES, true);
    }

    /** Move the deal to a new stage, log it and, on completion, split the commission. */
    public function advance(string $status, ?string $note, ?User $by): void
    {
        DB::transaction(function () use ($status, $note, $by) {
            $this->update([
                'status' => $status,
                'closed_at' => in_array($status, ['completed', 'cancelled']) ? now() : null,
            ]);
            $this->updates()->create(['status' => $status, 'note' => $note, 'user_id' => $by?->id]);

            if ($status === 'completed') {
                $this->generateCommissions();
                $this->property->update(['status' => $this->type === 'rent' ? 'rented' : 'sold']);
            }
            if ($status === 'cancelled') {
                $this->commissions()->where('status', '!=', 'paid')->delete();
            }
        });
    }

    /**
     * Commission split rules:
     *  - In-house deal: agent earns their commission_rate % of the pool; Terra keeps the rest.
     *  - Partner deal: Terra keeps the plan's platform fee %; the partner gets the remainder.
     *    If a subcontractor closed it, they earn their commission_rate % of the partner's share.
     *  - Independent-agent deal: Terra keeps the agent's plan platform fee %; the agent gets the remainder.
     *  - A referral partner (lead referred_by) earns the referral % setting from Terra's share.
     */
    public function generateCommissions(): void
    {
        $this->commissions()->delete();
        $pool = (float) $this->commission_amount;
        $rows = [];

        if ($this->partner_id) {
            $fee = (float) ($this->partner->activeSubscription?->plan?->platform_fee ?? Setting::get('partner_platform_fee', 20));
            $companyAmt = $pool * $fee / 100;
            $partnerPool = $pool - $companyAmt;
            $agentAmt = 0;
            if ($this->agent_id && $this->agent_id !== $this->partner_id) {
                $agentAmt = $partnerPool * (float) $this->agent->commission_rate / 100;
                $rows[] = ['user_id' => $this->agent_id, 'beneficiary' => 'agent', 'rate' => $this->agent->commission_rate, 'amount' => $agentAmt];
            }
            $rows[] = ['user_id' => $this->partner_id, 'beneficiary' => 'partner', 'rate' => 100 - $fee, 'amount' => $partnerPool - $agentAmt];
        } elseif ($this->agent?->isIndependentAgent()) {
            $fee = (float) ($this->agent->activeSubscription?->plan?->platform_fee ?? Setting::get('partner_platform_fee', 20));
            $companyAmt = $pool * $fee / 100;
            $rows[] = ['user_id' => $this->agent_id, 'beneficiary' => 'agent', 'rate' => 100 - $fee, 'amount' => $pool - $companyAmt];
        } else {
            $agentRate = (float) ($this->agent?->commission_rate ?? 0);
            $agentAmt = $pool * $agentRate / 100;
            if ($this->agent_id) {
                $rows[] = ['user_id' => $this->agent_id, 'beneficiary' => 'agent', 'rate' => $agentRate, 'amount' => $agentAmt];
            }
            $companyAmt = $pool - $agentAmt;
        }

        $referrer = $this->client_id
            ? Lead::where('client_id', $this->client_id)->whereNotNull('referred_by')->latest()->value('referred_by')
            : null;
        if ($referrer && $referrer !== $this->partner_id) {
            $refRate = (float) Setting::get('referral_commission', 10);
            $refAmt = $pool * $refRate / 100;
            $rows[] = ['user_id' => $referrer, 'beneficiary' => 'referral', 'rate' => $refRate, 'amount' => $refAmt];
            $companyAmt -= $refAmt;
        }

        $rows[] = ['user_id' => null, 'beneficiary' => 'company', 'rate' => $pool > 0 ? round($companyAmt / $pool * 100, 2) : 0, 'amount' => $companyAmt];

        foreach ($rows as $row) {
            $this->commissions()->create($row + ['status' => 'pending']);
        }
    }
}
