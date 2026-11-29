<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Charts;

class DashboardController extends Controller
{
    public function index()
    {
        $companyRevenue = Commission::where('beneficiary', 'company')->sum('amount') + Subscription::whereIn('status', ['active', 'expired'])->sum('amount');

        [$labels, $volume] = Charts::monthlySeries(Transaction::where('status', 'completed'), 'amount', 12, 'closed_at');
        [, $commission] = Charts::monthlySeries(Commission::where('beneficiary', 'company'), 'amount');

        return view('admin.dashboard', [
            'stats' => [
                'users' => User::count(),
                'clients' => User::role('client')->count(),
                'agents' => User::role('agent')->count(),
                'partners' => User::role('partner')->count(),
                'listings' => Property::published()->count(),
                'pending' => Property::where('status', 'pending')->count(),
                'leads' => Lead::whereNotIn('status', ['won', 'lost'])->count(),
                'unassigned' => Lead::whereNull('assigned_to')->whereNull('partner_id')->count(),
                'deals' => Transaction::whereNotIn('status', ['completed', 'cancelled'])->count(),
                'volume' => Transaction::where('status', 'completed')->sum('amount'),
                'revenue' => $companyRevenue,
                'expenses' => Expense::sum('amount'),
                'payouts' => Commission::where('beneficiary', '!=', 'company')->where('status', '!=', 'paid')->sum('amount'),
                'inquiries' => Inquiry::where('status', 'new')->count(),
            ],
            'salesChart' => Charts::multi($labels, ['Sales volume' => $volume]),
            'revenueChart' => Charts::multi($labels, ['Terra commission revenue' => $commission], 'line'),
            'typeChart' => Charts::doughnut(Property::published()->selectRaw('type, count(*) c')->groupBy('type')->pluck('c', 'type')->all()),
            'pendingProperties' => Property::with('submitter', 'images')->where('status', 'pending')->latest()->take(5)->get(),
            'recentTransactions' => Transaction::with('property', 'agent')->latest()->take(6)->get(),
            'unassignedLeads' => Lead::whereNull('assigned_to')->whereNull('partner_id')->latest()->take(5)->get(),
            'topAgents' => User::whereIn('role', ['agent', 'partner'])->withSum(['agentTransactions as volume' => fn ($q) => $q->where('status', 'completed')], 'amount')
                ->orderByDesc('volume')->take(5)->get(),
        ]);
    }
}
