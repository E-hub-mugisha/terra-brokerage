<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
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

        return view('shared.properties-index', compact('properties'));
    }

    public function create()
    {
        return view('shared.property-form', ['property' => new Property(['purpose' => 'sale', 'type' => 'house'])]);
    }

    public function store(Request $request)
    {
        $agent = $request->user();
        $this->service->save($request, new Property, [
            'agent_id' => $agent->id,
            'partner_id' => $agent->partner_id,
            'status' => $request->boolean('draft') ? 'draft' : 'pending',
        ]);

        return redirect()->route('agent.properties.index')->with('success', 'Property submitted for admin approval.');
    }

    public function edit(Request $request, Property $property)
    {
        $this->authorizeOwn($request, $property);

        return view('shared.property-form', compact('property'));
    }

    public function update(Request $request, Property $property)
    {
        $this->authorizeOwn($request, $property);
        // Material edits to a live/rejected listing send it back for re-approval.
        $status = $request->boolean('draft') ? 'draft' : (in_array($property->status, ['sold', 'rented']) ? $property->status : 'pending');
        $this->service->save($request, $property, ['status' => $status]);

        return redirect()->route('agent.properties.index')->with('success', 'Property updated'.($status === 'pending' ? ' and sent for re-approval.' : '.'));
    }

    public function destroy(Request $request, Property $property)
    {
        $this->authorizeOwn($request, $property);
        abort_if($property->transactions()->exists(), 422, 'Properties with transactions cannot be deleted.');
        $this->service->delete($property);

        return back()->with('success', 'Property deleted.');
    }

    private function authorizeOwn(Request $request, Property $property): void
    {
        abort_unless($property->agent_id === $request->user()->id, 403);
    }
}
