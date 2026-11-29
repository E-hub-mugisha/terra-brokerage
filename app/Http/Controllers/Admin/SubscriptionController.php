<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        // Expire subscriptions whose period has ended.
        Subscription::where('status', 'active')->whereDate('ends_at', '<', now())->update(['status' => 'expired']);

        return view('admin.subscriptions', [
            'subscriptions' => Subscription::with('user', 'plan')
                ->when($request->status, fn ($q, $v) => $q->where('status', $v))
                ->orderByRaw("FIELD(status, 'pending', 'active', 'expired', 'cancelled')")->latest()->paginate(20)->withQueryString(),
            'plans' => SubscriptionPlan::withCount(['subscriptions as active_count' => fn ($q) => $q->where('status', 'active')])->orderBy('price')->get(),
            'mrr' => Subscription::where('status', 'active')->with('plan')->get()->sum(fn ($s) => $s->amount / max(1, $s->plan->duration_days) * 30),
        ]);
    }

    public function update(Request $request, Subscription $subscription)
    {
        $request->validate(['action' => ['required', 'in:activate,cancel']]);

        if ($request->action === 'activate') {
            // A new activation replaces any currently active subscription.
            $subscription->user->subscriptions()->where('status', 'active')->whereKeyNot($subscription->id)->update(['status' => 'expired']);
            $subscription->activate();

            alert_users($subscription->user, 'Your partner room is active', $subscription->plan->name.' plan, valid until '.$subscription->ends_at->format('d M Y').'.', route('partner.dashboard'), 'rocket-takeoff', 'success');

            return back()->with('success', $subscription->user->name.'\'s '.$subscription->plan->name.' plan is active until '.$subscription->ends_at->format('d M Y').'.');
        }

        $subscription->update(['status' => 'cancelled']);
        if (! $subscription->user->subscriptions()->where('status', 'active')->exists()) {
            $subscription->user->update(['status' => 'pending']);
        }

        return back()->with('success', 'Subscription cancelled.');
    }

    public function storePlan(Request $request)
    {
        SubscriptionPlan::create($this->validated($request));

        return back()->with('success', 'Plan created.');
    }

    public function updatePlan(Request $request, SubscriptionPlan $plan)
    {
        $plan->update($this->validated($request, $plan));

        return back()->with('success', 'Plan updated.');
    }

    private function validated(Request $request, ?SubscriptionPlan $plan = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'max_listings' => ['required', 'integer', 'min:0'],
            'max_subcontractors' => ['required', 'integer', 'min:0'],
            'platform_fee' => ['required', 'numeric', 'between:0,100'],
            'features' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        $data['slug'] = \Illuminate\Support\Str::slug($data['name']).($plan ? '' : '-'.strtolower(\Illuminate\Support\Str::random(3)));
        if ($plan) {
            unset($data['slug']);
        }

        return $data;
    }
}
