<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\Transaction;
use App\Models\User;
use App\Support\Charts;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->subMonths(11)->startOfMonth();
        $to = ($request->date('to') ?? now())->endOfDay();

        $deals = Transaction::where('transactions.status', 'completed')->whereBetween('transactions.closed_at', [$from, $to]);
        $leads = Lead::whereBetween('created_at', [$from, $to]);

        $byType = (clone $deals)->join('properties', 'properties.id', '=', 'transactions.property_id')
            ->selectRaw('properties.type t, SUM(transactions.amount) s')->groupBy('t')->pluck('s', 't')->map(fn ($v) => (float) $v)->all();
        $byDistrict = (clone $deals)->join('properties', 'properties.id', '=', 'transactions.property_id')
            ->selectRaw('properties.district d, COUNT(*) c, SUM(transactions.amount) s')->groupBy('d')->orderByDesc('s')->get();

        $leaderboard = User::whereIn('role', ['agent', 'partner'])
            ->withCount(['agentTransactions as deals' => fn ($q) => $q->where('status', 'completed')->whereBetween('closed_at', [$from, $to])])
            ->withSum(['agentTransactions as volume' => fn ($q) => $q->where('status', 'completed')->whereBetween('closed_at', [$from, $to])], 'amount')
            ->withCount(['assignedLeads as leads' => fn ($q) => $q->whereBetween('created_at', [$from, $to])])
            ->withCount(['assignedLeads as won' => fn ($q) => $q->where('status', 'won')->whereBetween('created_at', [$from, $to])])
            ->withSum(['commissions as earned' => fn ($q) => $q->whereBetween('created_at', [$from, $to])], 'amount')
            ->orderByDesc('volume')->take(15)->get();

        $months = max(1, (int) ceil($from->diffInMonths($to)) + 1);
        [$labels, $sale] = Charts::monthlySeries(Transaction::where('status', 'completed')->where('type', 'sale'), 'amount', min($months, 24), 'closed_at');
        [, $rent] = Charts::monthlySeries(Transaction::where('status', 'completed')->where('type', 'rent'), 'amount', min($months, 24), 'closed_at');
        [, $newLeads] = Charts::monthlySeries(Lead::query(), null, min($months, 24));
        [, $newListings] = Charts::monthlySeries(Property::query(), null, min($months, 24));

        $totalLeads = (clone $leads)->count();

        return view('admin.reports', [
            'from' => $from, 'to' => $to,
            'kpis' => [
                'volume' => (clone $deals)->sum('amount'),
                'deals' => (clone $deals)->count(),
                'avg' => (clone $deals)->avg('amount') ?? 0,
                'commission' => (clone $deals)->sum('commission_amount'),
                'leads' => $totalLeads,
                'conversion' => $totalLeads ? round((clone $leads)->where('status', 'won')->count() / $totalLeads * 100, 1) : 0,
                'listings' => Property::whereBetween('created_at', [$from, $to])->count(),
                'clients' => User::role('client')->whereBetween('created_at', [$from, $to])->count(),
            ],
            'salesChart' => Charts::multi($labels, ['Sales' => $sale, 'Rentals' => $rent]),
            'activityChart' => Charts::multi($labels, ['New leads' => $newLeads, 'New listings' => $newListings], 'line'),
            'typeChart' => Charts::doughnut($byType),
            'sourceChart' => Charts::doughnut((clone $leads)->selectRaw('source, count(*) c')->groupBy('source')->pluck('c', 'source')->all()),
            'byDistrict' => $byDistrict,
            'leaderboard' => $leaderboard,
            'channel' => [
                'terra' => (clone $deals)->whereNull('partner_id')->sum('amount'),
                'partner' => (clone $deals)->whereNotNull('partner_id')->sum('amount'),
            ],
        ]);
    }

    /** CSV exports for spreadsheets / accounting. */
    public function export(string $type)
    {
        [$headers, $rows] = match ($type) {
            'transactions' => [
                ['Reference', 'Property', 'Type', 'Client', 'Agent', 'Partner', 'Amount', 'Commission %', 'Commission', 'Status', 'Opened', 'Closed'],
                Transaction::with('property', 'client', 'agent', 'partner')->latest()->get()->map(fn ($t) => [
                    $t->reference, $t->property->title, $t->type, $t->client?->name, $t->agent?->name, $t->partner?->company_name ?? $t->partner?->name,
                    $t->amount, $t->commission_rate, $t->commission_amount, $t->status, $t->created_at->toDateString(), $t->closed_at?->toDateString(),
                ]),
            ],
            'properties' => [
                ['Reference', 'Title', 'Type', 'Purpose', 'Price', 'District', 'Sector', 'Status', 'Owner', 'Owner phone', 'Agent', 'Partner', 'Views', 'Created'],
                Property::with('owner', 'agent', 'partner')->latest()->get()->map(fn ($p) => [
                    $p->reference, $p->title, $p->type, $p->purpose, $p->price, $p->district, $p->sector, $p->status,
                    $p->owner?->full_name, $p->owner?->phone, $p->agent?->name, $p->partner?->company_name, $p->views, $p->created_at->toDateString(),
                ]),
            ],
            'leads' => [
                ['Name', 'Phone', 'Email', 'Source', 'Interest', 'Budget', 'Status', 'Priority', 'Assigned to', 'Partner', 'Referred by', 'Created'],
                Lead::with('assignee', 'partner', 'referrer')->latest()->get()->map(fn ($l) => [
                    $l->name, $l->phone, $l->email, $l->source, $l->interest, $l->budget, $l->status, $l->priority,
                    $l->assignee?->name, $l->partner?->company_name, $l->referrer?->name, $l->created_at->toDateString(),
                ]),
            ],
            'commissions' => [
                ['Transaction', 'Beneficiary', 'Type', 'Rate %', 'Amount', 'Status', 'Created', 'Paid'],
                Commission::with('user', 'transaction')->latest()->get()->map(fn ($c) => [
                    $c->transaction->reference, $c->user?->name ?? 'Terra', $c->beneficiary, $c->rate, $c->amount, $c->status, $c->created_at->toDateString(), $c->paid_at?->toDateString(),
                ]),
            ],
            'owners' => [
                ['Name', 'Phone', 'Alt phone', 'Email', 'National ID', 'Address', 'Preferred contact', 'Best time', 'Listings', 'Last contacted', 'Notes'],
                PropertyOwner::withCount('properties')->orderBy('full_name')->get()->map(fn ($o) => [
                    $o->full_name, $o->phone, $o->alt_phone, $o->email, $o->national_id, $o->address, $o->preferred_contact,
                    $o->best_time_to_call, $o->properties_count, $o->last_contacted_at?->toDateString(), $o->notes,
                ]),
            ],
            default => abort(404),
        };

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, "terra-$type-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
