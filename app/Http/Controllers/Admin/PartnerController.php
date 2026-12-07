<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Lead;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Independent partners: brokerages running their business on Terra through a subscription. */
class PartnerController extends Controller
{
    public function index(Request $request)
    {
        $partners = User::role('partner')
            ->with(['activeSubscription.plan', 'latestSubscription.plan'])
            ->withCount([
                'partnerProperties as live_listings' => fn ($q) => $q->where('status', 'approved'),
                'subcontractors as team_count',
                'partnerTransactions as deals_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->withSum(['partnerTransactions as volume' => fn ($q) => $q->where('status', 'completed')], 'amount')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('company_name', 'like', "%$v%")->orWhere('name', 'like', "%$v%")
                ->orWhere('email', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")->orWhere('location', 'like', "%$v%")))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->plan, fn ($q, $v) => $q->whereHas('activeSubscription', fn ($s) => $s->where('subscription_plan_id', $v)))
            ->orderBy($request->sort === 'recent' ? 'created_at' : 'company_name', $request->sort === 'recent' ? 'desc' : 'asc')
            ->paginate(20)->withQueryString();

        return view('admin.partners.index', [
            'partners' => $partners,
            'plans' => SubscriptionPlan::forAudience('partner')->orderBy('price')->get(),
            'stats' => [
                'total' => User::role('partner')->count(),
                'active' => User::role('partner')->where('status', 'active')->count(),
                'pending' => User::role('partner')->where('status', 'pending')->count(),
                'expiring' => Subscription::where('status', 'active')->whereDate('ends_at', '<=', now()->addDays(7))
                    ->whereHas('user', fn ($u) => $u->where('role', 'partner'))->count(),
            ],
        ]);
    }

    public function show(User $partner)
    {
        $this->ensurePartner($partner);
        $partner->load(['activeSubscription.plan', 'subscriptions.plan', 'subcontractors' => fn ($q) => $q->withCount([
            'agentProperties as listings' => fn ($p) => $p->where('status', 'approved'),
            'agentTransactions as deals' => fn ($t) => $t->where('status', 'completed'),
        ])]);

        $deals = Transaction::where('partner_id', $partner->id);

        return view('admin.partners.show', [
            'partner' => $partner,
            'quota' => $partner->listingQuota(),
            'listings' => $partner->partnerProperties()->with('agent')->latest()->take(8)->get(),
            'transactions' => (clone $deals)->with('property', 'client', 'agent')->latest()->take(8)->get(),
            'stats' => [
                'live' => $partner->partnerProperties()->where('status', 'approved')->count(),
                'pending' => $partner->partnerProperties()->where('status', 'pending')->count(),
                'leads' => Lead::where('partner_id', $partner->id)->whereNotIn('status', ['won', 'lost'])->count(),
                'deals' => (clone $deals)->where('status', 'completed')->count(),
                'volume' => (clone $deals)->where('status', 'completed')->sum('amount'),
                'terra_fees' => Commission::where('beneficiary', 'company')->whereHas('transaction', fn ($t) => $t->where('partner_id', $partner->id))->sum('amount'),
                'subscription_revenue' => $partner->subscriptions->whereIn('status', ['active', 'expired'])->sum('amount'),
            ],
        ]);
    }

    public function create()
    {
        return view('admin.partners.form', [
            'partner' => new User(['role' => 'partner', 'status' => 'pending', 'auto_publish' => true]),
            'plans' => SubscriptionPlan::available()->forAudience('partner')->orderBy('price')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'plan_id' => ['nullable', Rule::exists('subscription_plans', 'id')->whereIn('audience', ['partner', 'both'])],
            'subscription_status' => ['required_with:plan_id', 'nullable', 'in:active,pending'],
            'payment_reference' => ['nullable', 'string', 'max:120'],
        ]);

        $partner = DB::transaction(function () use ($request, $data) {
            $partner = User::create($this->profile($request, $data) + [
                'role' => 'partner',
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'email_verified_at' => now(),
                'commission_rate' => 100,
                // Without an active subscription the partner room stays locked.
                'status' => $request->subscription_status === 'active' ? 'active' : 'pending',
            ]);

            if (! empty($data['plan_id'])) {
                $plan = SubscriptionPlan::findOrFail($data['plan_id']);
                $sub = $partner->subscriptions()->create([
                    'subscription_plan_id' => $plan->id, 'amount' => $plan->price,
                    'payment_reference' => $data['payment_reference'] ?? null, 'status' => 'pending',
                ]);
                if ($data['subscription_status'] === 'active') {
                    $sub->activate();
                }
            }

            return $partner;
        });

        return redirect()->route('admin.partners.show', $partner)->with('success', ($partner->company_name ?? $partner->name).' added as an independent partner.');
    }

    public function edit(User $partner)
    {
        $this->ensurePartner($partner);

        return view('admin.partners.form', ['partner' => $partner, 'plans' => collect()]);
    }

    public function update(Request $request, User $partner)
    {
        $this->ensurePartner($partner);
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($partner->id)],
            'password' => ['nullable', Password::defaults()],
            'status' => ['required', 'in:active,pending,suspended'],
        ]);

        $attrs = $this->profile($request, $data, $partner) + ['email' => $data['email'], 'status' => $data['status']];
        if (! empty($data['password'])) {
            $attrs['password'] = Hash::make($data['password']);
        }
        if ($attrs['status'] === 'active' && ! $partner->subscriptions()->where('status', 'active')->exists()) {
            return back()->withInput()->withErrors(['status' => 'This partner has no active subscription. Activate or add one in Subscriptions first.']);
        }
        $partner->update($attrs);

        return redirect()->route('admin.partners.show', $partner)->with('success', 'Partner details updated.');
    }

    public function destroy(User $partner, PropertyService $properties)
    {
        $this->ensurePartner($partner);

        if (Transaction::where('partner_id', $partner->id)->exists()) {
            return back()->with('error', 'This partner has transactions on record and cannot be deleted. Suspend the account instead.');
        }
        if ($partner->subcontractors()->exists()) {
            return back()->with('error', 'This partner still has team members. Remove or reassign them in Users first, or suspend the partner instead.');
        }

        DB::transaction(function () use ($partner, $properties) {
            foreach ($partner->partnerProperties()->get() as $property) {
                $properties->delete($property);
            }
            Lead::where('partner_id', $partner->id)->update(['partner_id' => null]); // leads return to Terra's pool
            $partner->delete(); // subscriptions cascade
        });

        return redirect()->route('admin.partners.index')->with('success', 'Partner deleted.');
    }

    private function ensurePartner(User $user): void
    {
        abort_unless($user->isPartner(), 404);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'company_name' => ['required', 'string', 'max:160'],
            'phone' => ['required', 'string', 'max:30'],
            'license_no' => ['nullable', 'string', 'max:60'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /** Profile fields; the auto-publish switch is the super admin's call (others keep the current value). */
    private function profile(Request $request, array $data, ?User $partner = null): array
    {
        $attrs = collect($data)->only(['name', 'company_name', 'phone', 'license_no', 'specialization', 'location', 'bio'])->all();
        $attrs['auto_publish'] = $request->user()->isSuperAdmin() ? $request->boolean('auto_publish') : ($partner?->auto_publish ?? true);

        return $attrs;
    }
}
