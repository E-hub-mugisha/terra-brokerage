<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Partners refer clients to Terra's in-house team.
 * If the referred client closes a deal, the partner earns the referral commission.
 */
class ReferralController extends Controller
{
    public function index(Request $request)
    {
        $referrals = Lead::with('assignee', 'client')->where('referred_by', $request->user()->id)->latest()->paginate(15);

        return view('partner.referrals', [
            'referrals' => $referrals,
            'rate' => setting('referral_commission', 10),
            'earned' => \App\Models\Commission::where('user_id', $request->user()->id)->where('beneficiary', 'referral')->sum('amount'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'interest' => ['required', 'in:buy,rent,sell,invest'],
            'property_type' => ['nullable', Rule::in(Property::TYPES)],
            'preferred_location' => ['nullable', 'string', 'max:80'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $client = ! empty($data['email']) ? User::where('email', $data['email'])->where('role', 'client')->first() : null;

        Lead::create($data + [
            'source' => 'referral',
            'referred_by' => $request->user()->id,
            'client_id' => $client?->id,
            'status' => 'new',
            'priority' => 'high',
        ]);

        return back()->with('success', 'Referral sent to Terra. You will see its progress here.');
    }
}
