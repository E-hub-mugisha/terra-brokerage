<?php

namespace App\Http\Controllers\Agent;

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
        $agent = $request->user();
        $leads = Lead::where('assigned_to', $agent->id);
        $deals = Transaction::where('agent_id', $agent->id);

        $totalLeads = (clone $leads)->count();
        $won = (clone $leads)->where('status', 'won')->count();
        $completed = (clone $deals)->where('status', 'completed');
        $avgDays = (clone $completed)->whereNotNull('closed_at')->selectRaw('AVG(DATEDIFF(closed_at, created_at)) d')->value('d');

        [$labels, $dealCounts] = Charts::monthlySeries((clone $deals)->where('status', 'completed'), null, 12, 'closed_at');
        [, $volume] = Charts::monthlySeries((clone $deals)->where('status', 'completed'), 'amount', 12, 'closed_at');

        // Rank among in-house peers by completed sales volume this year
        $ranking = Transaction::where('status', 'completed')->whereYear('closed_at', now()->year)->whereNotNull('agent_id')
            ->selectRaw('agent_id, SUM(amount) v')->groupBy('agent_id')->orderByDesc('v')->pluck('agent_id')->values();
        $rank = $ranking->search($agent->id);

        return view('shared.performance', [
            'title' => 'My performance',
            'kpis' => [
                ['Conversion rate', $totalLeads ? round($won / $totalLeads * 100, 1).'%' : '0%', 'bullseye', 'success', "$won of $totalLeads leads won"],
                ['Deals closed', (clone $completed)->count(), 'trophy', 'warning', 'all time'],
                ['Sales volume', short_money((clone $completed)->sum('amount')), 'graph-up', 'primary', 'RWF, completed deals'],
                ['Avg. days to close', $avgDays ? round($avgDays) : '—', 'hourglass-split', 'info', 'from opening to completion'],
                ['Commission earned', short_money(Commission::where('user_id', $agent->id)->sum('amount')), 'wallet2', 'success', 'RWF, all time'],
                ['Active listings', $agent->agentProperties()->where('status', 'approved')->count(), 'buildings', 'secondary', 'approved & live'],
                ['Viewings done', $agent->agentAppointments()->where('status', 'completed')->count(), 'calendar-check', 'primary', 'completed'],
                ['Leaderboard rank', $rank === false ? '—' : '#'.($rank + 1), 'award', 'warning', 'by '.now()->year.' sales volume'],
            ],
            'dealsChart' => Charts::multi($labels, ['Deals closed' => $dealCounts]),
            'volumeChart' => Charts::multi($labels, ['Sales volume (RWF)' => $volume], 'line'),
            'sourceChart' => Charts::doughnut((clone $leads)->selectRaw('source, count(*) c')->groupBy('source')->pluck('c', 'source')->all()),
            'funnelChart' => Charts::doughnut((clone $leads)->selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status')->all()),
            'team' => null,
        ]);
    }
}
