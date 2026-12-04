<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Partner\PropertyController as PartnerProperties;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function __construct(private PropertyService $service) {}

    public function index(Request $request)
    {
        $properties = $request->user()->agentProperties()->with('images', 'owner')
            ->withCount(['inquiries', 'appointments', 'offers'])
            ->filter($request->only('q', 'status', 'type', 'purpose'))
            ->latest()->paginate(12)->withQueryString();

        $agent = $request->user();

        return view('shared.properties-index', ['properties' => $properties] + ($agent->isIndependentAgent() ? ['quota' => $agent->listingQuota()] : []));
    }

    public function create(Request $request)
    {
        if ($this->overQuota($request)) {
            return redirect()->route('agent.properties.index')->with('error', 'You have reached your plan listing limit. Upgrade your subscription to add more.');
        }

        return view('shared.property-form', ['property' => new Property(['purpose' => 'sale', 'type' => 'house'])]);
    }

    public function store(Request $request)
    {
        $agent = $request->user();
        abort_if($this->overQuota($request), 422, 'Listing limit reached.');

        $property = new Property;
        $this->service->save($request, $property, [
            'agent_id' => $agent->id,
            'partner_id' => $agent->partner_id,
        ] + $this->service->statusFor($request, $property));

        return redirect()->route('agent.properties.index')->with('success', PartnerProperties::savedMessage($property->status));
    }

    public function edit(Request $request, Property $property)
    {
        $this->authorizeOwn($request, $property);

        return view('shared.property-form', compact('property'));
    }

    public function update(Request $request, Property $property)
    {
        $this->authorizeOwn($request, $property);
        // Material edits to a live/rejected listing send it back for re-approval (unless the agent self-publishes).
        $this->service->save($request, $property, $this->service->statusFor($request, $property));

        return redirect()->route('agent.properties.index')->with('success', PartnerProperties::savedMessage($property->status));
    }

    public function destroy(Request $request, Property $property)
    {
        $this->authorizeOwn($request, $property);
        abort_if($property->transactions()->exists(), 422, 'Properties with transactions cannot be deleted.');
        $this->service->delete($property);

        return back()->with('success', 'Property deleted.');
    }

    /** Independent agents are limited by their plan's listing quota. */
    private function overQuota(Request $request): bool
    {
        $agent = $request->user();
        if (! $agent->isIndependentAgent()) {
            return false;
        }
        $quota = $agent->listingQuota();

        return $quota['used'] >= $quota['max'];
    }

    private function authorizeOwn(Request $request, Property $property): void
    {
        abort_unless($property->agent_id === $request->user()->id, 403);
    }
}
