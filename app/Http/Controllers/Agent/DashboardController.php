<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Support\Charts;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $agent = $request->user();

        return view('agent.dashboard', [
            'agent' => $agent,
            'stats' => [
                'listings' => $agent->agentProperties()->where('status', 'approved')->count(),
                'pending' => $agent->agentProperties()->where('status', 'pending')->count(),
                'leads' => $agent->assignedLeads()->whereNotIn('status', ['won', 'lost'])->count(),
                'deals' => $agent->agentTransactions()->whereNotIn('status', ['completed', 'cancelled'])->count(),
                'closed' => $agent->agentTransactions()->where('status', 'completed')->count(),
                'earned' => Commission::where('user_id', $agent->id)->sum('amount'),
                'unpaid' => Commission::where('user_id', $agent->id)->where('status', '!=', 'paid')->sum('amount'),
            ],
            'appointments' => $agent->agentAppointments()->with('property', 'client')->whereIn('status', ['pending', 'confirmed'])
                ->where('scheduled_at', '>=', now()->startOfDay())->orderBy('scheduled_at')->take(5)->get(),
            'followUps' => $agent->assignedLeads()->whereNotIn('status', ['won', 'lost'])->orderByRaw('next_follow_up IS NULL, next_follow_up')->take(5)->get(),
            'offers' => $agent->agentOffers()->with('property', 'client')->where('status', 'pending')->latest()->take(5)->get(),
            'chart' => Charts::monthly(Commission::where('user_id', $agent->id), 'amount', 'Commission earned'),
            'pipeline' => $agent->assignedLeads()->selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
