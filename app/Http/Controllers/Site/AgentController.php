<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class AgentController extends Controller
{
    public function index(Request $request)
    {
        $agents = User::whereIn('role', ['agent', 'partner'])->active()
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('location', 'like', "%$v%")->orWhere('specialization', 'like', "%$v%")))
            ->when($request->kind === 'agents', fn ($q) => $q->where('role', 'agent'))
            ->when($request->kind === 'partners', fn ($q) => $q->where('role', 'partner'))
            ->withCount([
                'agentProperties as listings' => fn ($q) => $q->where('status', 'approved'),
                'agentTransactions as deals' => fn ($q) => $q->where('status', 'completed'),
                'reviewsReceived as reviews_count' => fn ($q) => $q->published(),
            ])
            ->withAvg(['reviewsReceived as rating' => fn ($q) => $q->published()], 'rating')
            ->orderBy('role')->orderBy('name')->paginate(12)->withQueryString();

        return view('site.agents.index', compact('agents'));
    }

    public function show(User $agent)
    {
        abort_unless(in_array($agent->role, ['agent', 'partner']) && $agent->status === 'active', 404);

        $column = $agent->isPartner() ? 'partner_id' : 'agent_id';
        $properties = \App\Models\Property::published()->with('images')->where($column, $agent->id)->latest()->paginate(9);
        $deals = \App\Models\Transaction::where($column, $agent->id)->where('status', 'completed')->count();

        $reviews = $agent->reviewsReceived()->published()->with('client', 'transaction.property')->latest()->take(10)->get();
        $rating = $agent->ratingSummary();
        $breakdown = $agent->reviewsReceived()->published()->selectRaw('rating, COUNT(*) c')->groupBy('rating')->pluck('c', 'rating');

        return view('site.agents.show', compact('agent', 'properties', 'deals', 'reviews', 'rating', 'breakdown'));
    }
}
