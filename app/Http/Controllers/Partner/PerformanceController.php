<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Lead;
use App\Models\Transaction;
use App\Support\Charts;
use Illuminate\Http\Request;

class PerformanceController extends Controller
{
    public function index(Request $request)
    {
        $partner = $request->user();
        $leads = Lead::where('partner_id', $partner->id);
        $deals = Transaction::where('partner_id', $partner->id);
        $completed = (clone $deals)->where('status', 'completed');
        $totalLeads = (clone $leads)->count();
        $won = (clone $leads)->where('status', 'won')->count();

        [$labels, $counts] = Charts::monthlySeries(clone $completed, null, 12, 'closed_at');
        [, $volume] = Charts::monthlySeries(clone $completed, 'amount', 12, 'closed_at');

        $members = $partner->subcontractors()->get()->prepend($partner);
        $team = $members->map(fn ($m) => [
            'user' => $m,
            'label' => $m->id === $partner->id ? 'Partner (you)' : 'Subcontractor',
            'listings' => $partner->partnerProperties()->where('agent_id', $m->id)->where('status', 'approved')->count(),
            'leads' => (clone $leads)->where('assigned_to', $m->id)->count(),
            'won' => (clone $leads)->where('assigned_to', $m->id)->where('status', 'won')->count(),
            'deals' => (clone $completed)->where('agent_id', $m->id)->count(),
            'volume' => (clone $completed)->where('agent_id', $m->id)->sum('amount'),
            'commission' => Commission::where('user_id', $m->id)->whereHas('transaction', fn ($q) => $q->where('partner_id', $partner->id))->sum('amount'),
        ]);

        return view('shared.performance', [
            'title' => 'Partnership performance',
            'kpis' => [
                ['Conversion rate', $totalLeads ? round($won / $totalLeads * 100, 1).'%' : '0%', 'bullseye', 'success', "$won of $totalLeads leads won"],
                ['Deals closed', (clone $completed)->count(), 'trophy', 'warning', 'by your workspace'],
                ['Sales volume', short_money((clone $completed)->sum('amount')), 'graph-up', 'primary', 'RWF, completed'],
                ['Partner earnings', short_money(Commission::where('user_id', $partner->id)->sum('amount')), 'wallet2', 'success', 'RWF, incl. referrals'],
                ['Live listings', $partner->partnerProperties()->where('status', 'approved')->count(), 'buildings', 'secondary', 'approved'],
                ['Team size', $partner->subcontractors()->count(), 'people', 'info', 'subcontractors'],
                ['Referrals sent', Lead::where('referred_by', $partner->id)->count(), 'share', 'primary', Lead::where('referred_by', $partner->id)->where('status', 'won')->count().' converted'],
                ['Open pipeline', short_money((clone $deals)->whereNotIn('status', ['completed', 'cancelled'])->sum('amount')), 'hourglass-split', 'warning', 'RWF in progress'],
            ],
            'dealsChart' => Charts::multi($labels, ['Deals closed' => $counts]),
            'volumeChart' => Charts::multi($labels, ['Sales volume (RWF)' => $volume], 'line'),
            'sourceChart' => Charts::doughnut((clone $leads)->selectRaw('source, count(*) c')->groupBy('source')->pluck('c', 'source')->all()),
            'funnelChart' => Charts::doughnut((clone $leads)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all()),
            'team' => $team,
        ]);
    }
}
