<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Transaction;
use App\Support\Charts;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $partner = $request->user()->load('activeSubscription.plan');
        $teamIds = $partner->subcontractors()->pluck('id')->push($partner->id);

        return view('partner.dashboard', [
            'partner' => $partner,
            'sub' => $partner->activeSubscription,
            'stats' => [
                'listings' => Property::where('partner_id', $partner->id)->where('status', 'approved')->count(),
                'pending' => Property::where('partner_id', $partner->id)->where('status', 'pending')->count(),
                'team' => $partner->subcontractors()->count(),
                'leads' => Lead::where('partner_id', $partner->id)->whereNotIn('status', ['won', 'lost'])->count(),
                'referrals' => Lead::where('referred_by', $partner->id)->count(),
                'deals' => Transaction::where('partner_id', $partner->id)->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'volume' => Transaction::where('partner_id', $partner->id)->where('status', 'completed')->sum('amount'),
                'earned' => Commission::where('user_id', $partner->id)->sum('amount'),
            ],
            'chart' => Charts::monthly(Transaction::where('partner_id', $partner->id)->where('status', 'completed'), 'amount', 'Sales volume', 'line', 'closed_at'),
            'leads' => Lead::with('assignee')->where('partner_id', $partner->id)->latest()->take(6)->get(),
            'transactions' => Transaction::with('property', 'agent')->where('partner_id', $partner->id)->latest()->take(5)->get(),
            'team' => $partner->subcontractors()->withCount([
                'agentTransactions as deals' => fn ($q) => $q->where('status', 'completed'),
                'assignedLeads as open_leads' => fn ($q) => $q->whereNotIn('status', ['won', 'lost']),
            ])->get(),
        ]);
    }
}
