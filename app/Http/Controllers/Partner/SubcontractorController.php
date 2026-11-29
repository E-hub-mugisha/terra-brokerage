<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Partners create agent accounts for their own team (subcontractors). */
class SubcontractorController extends Controller
{
    public function index(Request $request)
    {
        $partner = $request->user();

        return view('partner.subcontractors.index', [
            'subcontractors' => $partner->subcontractors()->withCount([
                'agentProperties as listings' => fn ($q) => $q->where('status', 'approved'),
                'assignedLeads as open_leads' => fn ($q) => $q->whereNotIn('status', ['won', 'lost']),
                'agentTransactions as deals' => fn ($q) => $q->where('status', 'completed'),
            ])->withSum('commissions as earned', 'amount')->get(),
            'limit' => $partner->activeSubscription?->plan?->max_subcontractors ?? 0,
        ]);
    }

    public function create(Request $request)
    {
        if (! $this->hasSeat($request->user())) {
            return redirect()->route('partner.subcontractors.index')->with('error', 'Your plan subcontractor limit is reached. Upgrade to add more.');
        }

        return view('partner.subcontractors.form', ['agent' => new User(['commission_rate' => 50])]);
    }

    public function store(Request $request)
    {
        $partner = $request->user();
        abort_unless($this->hasSeat($partner), 422, 'Subcontractor limit reached.');

        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);

        $partner->subcontractors()->create($data + [
            'role' => 'agent', 'status' => 'active', 'password' => Hash::make($data['password']),
            'company_name' => $partner->company_name, 'email_verified_at' => now(),
        ]);

        return redirect()->route('partner.subcontractors.index')->with('success', 'Subcontractor account created. Share the login details with them.');
    }

    public function edit(Request $request, User $subcontractor)
    {
        abort_unless($subcontractor->partner_id === $request->user()->id, 403);

        return view('partner.subcontractors.form', ['agent' => $subcontractor]);
    }

    public function update(Request $request, User $subcontractor)
    {
        abort_unless($subcontractor->partner_id === $request->user()->id, 403);
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($subcontractor->id)],
            'password' => ['nullable', Password::defaults()],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        $subcontractor->update($data);

        return redirect()->route('partner.subcontractors.index')->with('success', 'Subcontractor updated.');
    }

    public function toggle(Request $request, User $subcontractor)
    {
        abort_unless($subcontractor->partner_id === $request->user()->id, 403);
        $subcontractor->update(['status' => $subcontractor->status === 'active' ? 'suspended' : 'active']);

        return back()->with('success', $subcontractor->name.' is now '.$subcontractor->status.'.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
        ];
    }

    private function hasSeat(User $partner): bool
    {
        return $partner->subcontractors()->count() < ($partner->activeSubscription?->plan?->max_subcontractors ?? 0);
    }
}
