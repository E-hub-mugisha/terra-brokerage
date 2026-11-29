<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $partner = $request->user();

        return view('partner.subscription', [
            'partner' => $partner,
            'active' => $partner->activeSubscription()->with('plan')->first(),
            'history' => $partner->subscriptions()->with('plan')->latest()->get(),
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('price')->get(),
            'usage' => [
                'listings' => $partner->partnerProperties()->whereIn('status', ['approved', 'pending'])->count(),
                'team' => $partner->subcontractors()->count(),
            ],
        ]);
    }

    /** Request renewal / upgrade. Terra admin confirms payment and activates. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'payment_reference' => ['required', 'string', 'max:120'],
        ]);

        $partner = $request->user();
        if ($partner->subscriptions()->where('status', 'pending')->exists()) {
            return back()->with('error', 'You already have a subscription request awaiting confirmation.');
        }

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $partner->subscriptions()->create([
            'subscription_plan_id' => $plan->id, 'amount' => $plan->price,
            'payment_reference' => $data['payment_reference'], 'status' => 'pending',
        ]);

        alert_users(admins(), 'Partner subscription request', $request->user()->name.' requested a plan. Confirm payment to activate.', route('admin.subscriptions.index'), 'patch-check', 'orange');

        return back()->with('success', 'Subscription request sent. Terra will activate it once payment is confirmed.');
    }
}
