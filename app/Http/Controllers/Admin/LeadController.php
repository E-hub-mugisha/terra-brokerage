<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Agent\LeadController as AgentLeads;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = Lead::with('assignee', 'partner', 'referrer', 'property')
            ->filter($request->only('status', 'source', 'q'))
            ->when($request->scope === 'unassigned', fn ($q) => $q->whereNull('assigned_to')->whereNull('partner_id'))
            ->when($request->scope === 'partner', fn ($q) => $q->whereNotNull('partner_id'))
            ->when($request->scope === 'terra', fn ($q) => $q->whereNull('partner_id'))
            ->when($request->agent, fn ($q, $v) => $q->where('assigned_to', $v))
            ->latest()->paginate(20)->withQueryString();

        $agents = User::role('agent')->active()->whereNull('partner_id')
            ->withCount(['assignedLeads as open_leads' => fn ($q) => $q->whereNotIn('status', ['won', 'lost'])])->orderBy('name')->get();

        return view('admin.leads', [
            'leads' => $leads,
            'agents' => $agents,
            'counts' => Lead::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
            'unassigned' => Lead::whereNull('assigned_to')->whereNull('partner_id')->count(),
        ]);
    }

    public function store(Request $request)
    {
        Lead::create($request->validate(AgentLeads::rules() + ['assigned_to' => ['nullable', 'exists:users,id']]));

        return back()->with('success', 'Lead created.');
    }

    public function assign(Request $request, Lead $lead)
    {
        $data = $request->validate(['assigned_to' => ['required', 'exists:users,id']]);
        $agent = User::findOrFail($data['assigned_to']);
        $lead->update(['assigned_to' => $agent->id, 'status' => $lead->status === 'new' ? 'new' : $lead->status]);

        alert_users($agent, 'New lead assigned', $lead->name.' · '.label($lead->interest).($lead->budget ? ' · '.short_money($lead->budget) : ''), route('crm.leads.show', $lead), 'person-plus', 'orange');

        return back()->with('success', 'Lead "'.$lead->name.'" assigned to '.$agent->name.'.');
    }

    /** Round-robin: each unassigned Terra lead goes to the in-house agent with the fewest open leads. */
    public function autoAssign()
    {
        $agents = User::role('agent')->active()->whereNull('partner_id')
            ->withCount(['assignedLeads as load' => fn ($q) => $q->whereNotIn('status', ['won', 'lost'])])->get()
            ->mapWithKeys(fn ($a) => [$a->id => $a->load])->all();

        if (empty($agents)) {
            return back()->with('error', 'No active in-house agents to assign to.');
        }

        $count = 0;
        foreach (Lead::whereNull('assigned_to')->whereNull('partner_id')->oldest()->get() as $lead) {
            asort($agents);
            $agentId = array_key_first($agents);
            $lead->update(['assigned_to' => $agentId]);
            alert_users($agentId, 'New lead assigned', $lead->name.' · '.label($lead->interest), route('crm.leads.show', $lead), 'person-plus', 'orange');
            $agents[$agentId]++;
            $count++;
        }

        return back()->with('success', "$count lead(s) distributed across ".count($agents).' agents.');
    }
}
