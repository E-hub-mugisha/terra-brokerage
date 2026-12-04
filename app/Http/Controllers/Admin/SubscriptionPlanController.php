<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Subscription plans sold to independent partners and independent agents. */
class SubscriptionPlanController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.plans.index', [
            'plans' => SubscriptionPlan::withCount([
                'subscriptions',
                'subscriptions as active_count' => fn ($q) => $q->where('status', 'active'),
            ])->withSum(['subscriptions as revenue' => fn ($q) => $q->whereIn('status', ['active', 'expired'])], 'amount')
                ->when($request->audience, fn ($q, $v) => $q->where('audience', $v))
                ->orderBy('price')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.plans.form', ['plan' => new SubscriptionPlan(['duration_days' => 30, 'platform_fee' => 20, 'max_listings' => 10, 'max_subcontractors' => 0, 'audience' => 'partner', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = $this->uniqueSlug($data['name']);
        $plan = SubscriptionPlan::create($data);

        return redirect()->route('admin.plans.index')->with('success', 'Plan "'.$plan->name.'" created.');
    }

    public function edit(SubscriptionPlan $plan)
    {
        return view('admin.plans.form', ['plan' => $plan]);
    }

    public function update(Request $request, SubscriptionPlan $plan)
    {
        $plan->update($this->validated($request));

        return redirect()->route('admin.plans.index')->with('success', 'Plan "'.$plan->name.'" updated.');
    }

    public function destroy(SubscriptionPlan $plan)
    {
        // Deleting would cascade-delete subscription (payment) history: retire the plan instead.
        if ($plan->subscriptions()->exists()) {
            return back()->with('error', '"'.$plan->name.'" has subscriptions on record. Untick "Available for sign-up" to retire it instead.');
        }
        $plan->delete();

        return back()->with('success', 'Plan deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'audience' => ['required', Rule::in(array_keys(SubscriptionPlan::AUDIENCES))],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'max_listings' => ['required', 'integer', 'min:0'],
            'max_subcontractors' => ['required', 'integer', 'min:0'],
            'platform_fee' => ['required', 'numeric', 'between:0,100'],
            'features' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        if ($data['audience'] === 'agent') {
            $data['max_subcontractors'] = 0; // solo agents have no team
        }

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'plan';
        $slug = $base;
        for ($i = 2; SubscriptionPlan::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
