<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Operator subscriptions (independent partners + independent agents): list, add, edit, delete, activate, cancel. */
class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        // Expire subscriptions whose period has ended.
        Subscription::where('status', 'active')->whereDate('ends_at', '<', now())->update(['status' => 'expired']);

        return view('admin.subscriptions.index', [
            'subscriptions' => Subscription::with('user', 'plan')
                ->when($request->status, fn ($q, $v) => $q->where('status', $v))
                ->when($request->plan, fn ($q, $v) => $q->where('subscription_plan_id', $v))
                ->when($request->type === 'partner', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', 'partner')))
                ->when($request->type === 'agent', fn ($q) => $q->whereHas('user', fn ($u) => $u->where('role', 'agent')))
                ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('payment_reference', 'like', "%$v%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$v%")->orWhere('company_name', 'like', "%$v%")->orWhere('email', 'like', "%$v%"))))
                ->orderByRaw("FIELD(status, 'pending', 'active', 'expired', 'cancelled')")->latest()->paginate(20)->withQueryString(),
            'plans' => SubscriptionPlan::orderBy('price')->get(),
            'stats' => [
                'mrr' => Subscription::where('status', 'active')->with('plan')->get()->sum(fn ($s) => $s->amount / max(1, $s->plan->duration_days) * 30),
                'active' => Subscription::where('status', 'active')->count(),
                'pending' => Subscription::where('status', 'pending')->count(),
                'expiring' => Subscription::where('status', 'active')->whereDate('ends_at', '<=', now()->addDays(7))->count(),
            ],
        ]);
    }

    public function create(Request $request)
    {
        return view('admin.subscriptions.form', [
            'subscription' => new Subscription(['status' => 'active', 'user_id' => $request->integer('user') ?: null]),
            'operators' => $this->operators(),
            'plans' => SubscriptionPlan::orderBy('price')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $subscription = Subscription::create($this->validated($request));
        $this->afterSave($subscription);

        return redirect()->route('admin.subscriptions.index')->with('success', 'Subscription added for '.$subscription->user->name.'.');
    }

    public function edit(Subscription $subscription)
    {
        return view('admin.subscriptions.form', [
            'subscription' => $subscription,
            'operators' => $this->operators(),
            'plans' => SubscriptionPlan::orderBy('price')->get(),
        ]);
    }

    public function update(Request $request, Subscription $subscription)
    {
        $previousUser = $subscription->user;
        $subscription->update($this->validated($request));
        $this->afterSave($subscription->fresh());
        if ($previousUser->id !== $subscription->user_id) {
            $this->syncOperatorStatus($previousUser);
        }

        return redirect()->route('admin.subscriptions.index')->with('success', 'Subscription updated.');
    }

    /** Quick actions from the list: confirm payment & activate, or cancel. */
    public function status(Request $request, Subscription $subscription)
    {
        $request->validate(['action' => ['required', 'in:activate,cancel']]);

        if ($request->action === 'activate') {
            // A new activation replaces any currently active subscription.
            $subscription->user->subscriptions()->where('status', 'active')->whereKeyNot($subscription->id)->update(['status' => 'expired']);
            $subscription->activate();
            $this->notifyActivated($subscription);

            return back()->with('success', $subscription->user->name.'\'s '.$subscription->plan->name.' plan is active until '.$subscription->ends_at->format('d M Y').'.');
        }

        $subscription->update(['status' => 'cancelled']);
        $this->syncOperatorStatus($subscription->user);

        return back()->with('success', 'Subscription cancelled.');
    }

    public function destroy(Subscription $subscription)
    {
        $user = $subscription->user;
        $subscription->delete();
        $this->syncOperatorStatus($user);

        return back()->with('success', 'Subscription deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->where(fn ($q) => $q->where('role', 'partner')
                ->orWhere(fn ($w) => $w->where('role', 'agent')->whereNull('partner_id')->where('is_independent', true)))],
            'subscription_plan_id' => ['required', 'exists:subscription_plans,id'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:pending,active,expired,cancelled'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ], ['user_id.exists' => 'Subscriptions can only be added for independent partners or independent agents.']);

        $plan = SubscriptionPlan::findOrFail($data['subscription_plan_id']);
        $data['amount'] ??= $plan->price;

        // Active subscriptions need a period: default to today + plan duration.
        if ($data['status'] === 'active') {
            $data['starts_at'] ??= now()->toDateString();
            $data['ends_at'] ??= Carbon::parse($data['starts_at'])->addDays($plan->duration_days)->toDateString();
        }

        return $data;
    }

    /** Keep a single active subscription per operator and keep the account status in step. */
    private function afterSave(Subscription $subscription): void
    {
        if ($subscription->status === 'active') {
            $subscription->user->subscriptions()->where('status', 'active')->whereKeyNot($subscription->id)->update(['status' => 'expired']);
            if ($subscription->user->status === 'pending') { // suspended accounts stay suspended
                $subscription->user->update(['status' => 'active']);
                $this->notifyActivated($subscription);
            }

            return;
        }
        $this->syncOperatorStatus($subscription->user);
    }

    /** An operator without an active subscription goes back to pending (suspended accounts stay suspended). */
    private function syncOperatorStatus(User $user): void
    {
        if ($user->status === 'active' && ! $user->subscriptions()->where('status', 'active')->exists()) {
            $user->update(['status' => 'pending']);
        }
    }

    private function notifyActivated(Subscription $subscription): void
    {
        $user = $subscription->user;
        alert_users($user, 'Your '.($user->isPartner() ? 'partner' : 'agent').' room is active',
            $subscription->plan->name.' plan, valid until '.$subscription->ends_at?->format('d M Y').'.',
            route($user->dashboardRoute()), 'rocket-takeoff', 'success');
    }

    private function operators()
    {
        return User::where(fn ($q) => $q->where('role', 'partner')
            ->orWhere(fn ($w) => $w->where('role', 'agent')->whereNull('partner_id')->where('is_independent', true)))
            ->orderBy('name')->get();
    }
}
