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

        return view('shared.properties-index', ['properties' => $properties, 'quota' => $partner->listingQuota()]);
    }

    public function create(Request $request)
    {
        $quota = $request->user()->listingQuota();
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
        $quota = $partner->listingQuota();
        abort_if($quota['used'] >= $quota['max'], 422, 'Listing limit reached.');

        $property = new Property;
        $this->service->save($request, $property, [
            'partner_id' => $partner->id,
            'agent_id' => $this->resolveAgent($request),
        ] + $this->service->statusFor($request, $property));

        return redirect()->route('partner.properties.index')->with('success', self::savedMessage($property->status));
    }

    public function edit(Request $request, Property $property)
    {
        abort_unless($property->partner_id === $request->user()->id, 403);

        return view('shared.property-form', ['property' => $property, 'subcontractors' => $request->user()->subcontractors()->active()->get()]);
    }

    public function update(Request $request, Property $property)
    {
        abort_unless($property->partner_id === $request->user()->id, 403);
        $this->service->save($request, $property, ['agent_id' => $this->resolveAgent($request)] + $this->service->statusFor($request, $property));

        return redirect()->route('partner.properties.index')->with('success', self::savedMessage($property->status));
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

    /** Flash message describing where a saved listing ended up. */
    public static function savedMessage(string $status): string
    {
        return match ($status) {
            'approved' => 'Property saved and live on the marketplace.',
            'pending' => 'Property saved and sent to Terra for approval.',
            'draft' => 'Draft saved.',
            default => 'Property saved.',
        };
    }
}
