<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LeadController extends Controller
{
    public static function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email'],
            'phone' => ['required', 'string', 'max:30'],
            'source' => ['required', Rule::in(Lead::SOURCES)],
            'interest' => ['required', 'in:buy,rent,sell,invest'],
            'property_type' => ['nullable', Rule::in(Property::TYPES)],
            'preferred_location' => ['nullable', 'string', 'max:80'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'property_id' => ['nullable', 'exists:properties,id'],
            'status' => ['required', Rule::in(Lead::STATUSES)],
            'priority' => ['required', 'in:low,medium,high'],
            'next_follow_up' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }

    public function index(Request $request)
    {
        $base = $request->user()->assignedLeads();
        $leads = (clone $base)->with('property')->filter($request->only('status', 'source', 'q'))
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")->latest()->paginate(15)->withQueryString();
        $counts = (clone $base)->selectRaw('status, count(*) total')->groupBy('status')->pluck('total', 'status');

        return view('shared.leads-index', compact('leads', 'counts'));
    }

    public function create(Request $request)
    {
        return view('shared.lead-form', ['lead' => new Lead(['status' => 'new', 'priority' => 'medium', 'source' => 'walk_in']), 'properties' => $request->user()->agentProperties()->get()]);
    }

    public function store(Request $request)
    {
        $agent = $request->user();
        Lead::create($request->validate(self::rules()) + ['assigned_to' => $agent->id, 'partner_id' => $agent->partner_id]);

        return redirect()->route('agent.leads.index')->with('success', 'Lead added to your pipeline.');
    }

    public function edit(Request $request, Lead $lead)
    {
        abort_unless($lead->assigned_to === $request->user()->id, 403);

        return view('shared.lead-form', ['lead' => $lead, 'properties' => $request->user()->agentProperties()->get()]);
    }

    public function update(Request $request, Lead $lead)
    {
        abort_unless($lead->assigned_to === $request->user()->id, 403);
        $lead->update($request->validate(self::rules()));

        return redirect()->route('agent.leads.index')->with('success', 'Lead updated.');
    }
}
