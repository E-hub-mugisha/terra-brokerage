<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Subscription page for operators: independent partners and independent agents. */
class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isOperator(), 404);

        return view('shared.subscription', [
            'operator' => $user,
            'active' => $user->activeSubscription()->with('plan')->first(),
            'history' => $user->subscriptions()->with('plan')->latest()->get(),
            'plans' => SubscriptionPlan::available()->forAudience($user->planAudience())->orderBy('price')->get(),
            'usage' => [
                'listings' => $user->ownedProperties()->whereIn('status', ['approved', 'pending'])->count(),
                'team' => $user->isPartner() ? $user->subcontractors()->count() : null,
            ],
        ]);
    }

    /** Request renewal / upgrade. Terra admin confirms payment and activates. */
    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isOperator(), 404);

        $data = $request->validate([
            'plan_id' => ['required', Rule::exists('subscription_plans', 'id')->where('is_active', true)->whereIn('audience', [$user->planAudience(), 'both'])],
            'payment_reference' => ['required', 'string', 'max:120'],
        ]);

        if ($user->subscriptions()->where('status', 'pending')->exists()) {
            return back()->with('error', 'You already have a subscription request awaiting confirmation.');
        }

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $user->subscriptions()->create([
            'subscription_plan_id' => $plan->id, 'amount' => $plan->price,
            'payment_reference' => $data['payment_reference'], 'status' => 'pending',
        ]);

        $who = $user->isPartner() ? 'Partner' : 'Independent agent';
        alert_users(admins(), $who.' subscription request', $user->name.' requested the '.$plan->name.' plan. Confirm payment to activate.', route('admin.subscriptions.index'), 'patch-check', 'orange');

        return back()->with('success', 'Subscription request sent. Terra will activate it once payment is confirmed.');
    }
}
