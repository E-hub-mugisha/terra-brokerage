<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

/** Clients the agent is working with (via leads, viewings, offers or deals). */
class ClientController extends Controller
{
    public static function clientQuery(User $agent)
    {
        $id = $agent->id;

        return User::role('client')->where(fn ($q) => $q
            ->whereHas('clientAppointments', fn ($a) => $a->where('agent_id', $id))
            ->orWhereHas('clientOffers', fn ($o) => $o->where('agent_id', $id))
            ->orWhereHas('clientTransactions', fn ($t) => $t->where('agent_id', $id))
            ->orWhereIn('id', \App\Models\Lead::where('assigned_to', $id)->whereNotNull('client_id')->select('client_id')));
    }

    public function index(Request $request)
    {
        $agent = $request->user();
        $clients = self::clientQuery($agent)->with('clientProfile')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->withCount([
                'clientAppointments as viewings' => fn ($q) => $q->where('agent_id', $agent->id),
                'clientOffers as offers' => fn ($q) => $q->where('agent_id', $agent->id),
                'clientTransactions as deals' => fn ($q) => $q->where('agent_id', $agent->id),
            ])->orderBy('name')->paginate(15)->withQueryString();

        return view('agent.clients.index', compact('clients'));
    }

    public function show(Request $request, User $client)
    {
        $agent = $request->user();
        abort_unless(self::clientQuery($agent)->whereKey($client->id)->exists(), 403);

        $client->load('clientProfile');

        return view('agent.clients.show', [
            'client' => $client,
            'appointments' => $client->clientAppointments()->with('property')->where('agent_id', $agent->id)->latest('scheduled_at')->get(),
            'offers' => $client->clientOffers()->with('property')->where('agent_id', $agent->id)->latest()->get(),
            'transactions' => $client->clientTransactions()->with('property')->where('agent_id', $agent->id)->latest()->get(),
            'saved' => $client->savedProperties()->with('images')->take(6)->get(),
            'leads' => \App\Models\Lead::with('property')->where('client_id', $client->id)->where('assigned_to', $agent->id)->get(),
        ]);
    }
}
