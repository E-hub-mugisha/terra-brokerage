<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Agent\LeadController as AgentLeads;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;

/** Leads belonging to the partner workspace (their listings, their team). */
class LeadController extends Controller
{
    public function index(Request $request)
    {
        $base = Lead::where('partner_id', $request->user()->id);
        $leads = (clone $base)->with('property', 'assignee')->filter($request->only('status', 'source', 'q'))
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")->latest()->paginate(15)->withQueryString();
        $counts = (clone $base)->selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status');

        return view('shared.leads-index', compact('leads', 'counts'));
    }

    public function create(Request $request)
    {
        return view('shared.lead-form', $this->formData($request, new Lead(['status' => 'new', 'priority' => 'medium', 'source' => 'walk_in'])));
    }

    public function store(Request $request)
    {
        $data = $request->validate(AgentLeads::rules() + ['assigned_to' => ['nullable', 'integer']]);
        $data['assigned_to'] = $this->validAssignee($request, $data['assigned_to'] ?? null);
        Lead::create($data + ['partner_id' => $request->user()->id]);

        return redirect()->route('partner.leads.index')->with('success', 'Lead added.');
    }

    public function edit(Request $request, Lead $lead)
    {
        abort_unless($lead->partner_id === $request->user()->id, 403);

        return view('shared.lead-form', $this->formData($request, $lead));
    }

    public function update(Request $request, Lead $lead)
    {
        abort_unless($lead->partner_id === $request->user()->id, 403);
        $data = $request->validate(AgentLeads::rules() + ['assigned_to' => ['nullable', 'integer']]);
        $data['assigned_to'] = $this->validAssignee($request, $data['assigned_to'] ?? null);
        $lead->update($data);

        return redirect()->route('partner.leads.index')->with('success', 'Lead updated.');
    }

    private function formData(Request $request, Lead $lead): array
    {
        return [
            'lead' => $lead,
            'properties' => $request->user()->partnerProperties()->get(),
            'subcontractors' => $request->user()->subcontractors()->active()->get(),
        ];
    }

    private function validAssignee(Request $request, $id): ?int
    {
        $partner = $request->user();
        if (! $id) {
            return null;
        }

        return ((int) $id === $partner->id || $partner->subcontractors()->whereKey($id)->exists()) ? (int) $id : null;
    }
}
