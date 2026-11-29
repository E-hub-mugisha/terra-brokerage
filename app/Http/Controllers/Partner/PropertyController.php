<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\PropertyService;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function __construct(private PropertyService $service) {}

    public function index(Request $request)
    {
        $partner = $request->user();
        $properties = $partner->partnerProperties()->with('images', 'owner', 'agent')
            ->withCount(['inquiries', 'appointments', 'offers'])
            ->filter($request->only('q', 'status', 'type', 'purpose'))
            ->latest()->paginate(12)->withQueryString();

        return view('shared.properties-index', ['properties' => $properties, 'quota' => $this->quota($partner)]);
    }

    public function create(Request $request)
    {
        $quota = $this->quota($request->user());
        if ($quota['used'] >= $quota['max']) {
            return redirect()->route('partner.properties.index')->with('error', 'You have reached your plan listing limit. Upgrade your subscription to add more.');
        }

        return view('shared.property-form', [
            'property' => new Property(['purpose' => 'sale', 'type' => 'house']),
            'subcontractors' => $request->user()->subcontractors()->active()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $partner = $request->user();
        $quota = $this->quota($partner);
        abort_if($quota['used'] >= $quota['max'], 422, 'Listing limit reached.');

        $this->service->save($request, new Property, [
            'partner_id' => $partner->id,
            'agent_id' => $this->resolveAgent($request),
            'status' => $request->boolean('draft') ? 'draft' : 'pending',
        ]);

        return redirect()->route('partner.properties.index')->with('success', 'Property submitted to Terra for approval.');
    }

    public function edit(Request $request, Property $property)
    {
        abort_unless($property->partner_id === $request->user()->id, 403);

        return view('shared.property-form', ['property' => $property, 'subcontractors' => $request->user()->subcontractors()->active()->get()]);
    }

    public function update(Request $request, Property $property)
    {
        abort_unless($property->partner_id === $request->user()->id, 403);
        $status = $request->boolean('draft') ? 'draft' : (in_array($property->status, ['sold', 'rented']) ? $property->status : 'pending');
        $this->service->save($request, $property, ['status' => $status, 'agent_id' => $this->resolveAgent($request)]);

        return redirect()->route('partner.properties.index')->with('success', 'Property updated and sent for re-approval.');
    }

    public function destroy(Request $request, Property $property)
    {
        abort_unless($property->partner_id === $request->user()->id, 403);
        abort_if($property->transactions()->exists(), 422, 'Properties with transactions cannot be deleted.');
        $this->service->delete($property);

        return back()->with('success', 'Property deleted.');
    }

    /** Subcontractor chosen in the form, or the partner personally. */
    private function resolveAgent(Request $request): int
    {
        $id = (int) $request->input('agent_id');

        return $id && $request->user()->subcontractors()->whereKey($id)->exists() ? $id : $request->user()->id;
    }

    public static function quota($partner): array
    {
        $plan = $partner->activeSubscription?->plan;

        return [
            'plan' => $plan?->name ?? 'No',
            'max' => $plan?->max_listings ?? 0,
            'used' => $partner->partnerProperties()->whereIn('status', ['approved', 'pending'])->count(),
        ];
    }
}
