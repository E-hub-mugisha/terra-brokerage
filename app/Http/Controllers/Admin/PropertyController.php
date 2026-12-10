<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PropertyController extends Controller
{
    public function __construct(private PropertyService $service) {}

    public function index(Request $request)
    {
        $properties = Property::with('images', 'owner', 'agent', 'partner')->withCount('transactions')
            ->filter($request->only('q', 'status', 'type', 'purpose', 'district'))
            ->when($request->agent, fn ($q, $v) => $q->where('agent_id', $v))
            ->when($request->partner, fn ($q, $v) => $q->where('partner_id', $v))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.properties.index', [
            'properties' => $properties,
            'counts' => Property::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function approvals()
    {
        return view('admin.properties.approvals', [
            'properties' => Property::with('images', 'owner', 'agent', 'partner', 'submitter')->where('status', 'pending')->oldest()->paginate(10),
        ]);
    }

    public function show(Property $property)
    {
        $property->load('images', 'owner.properties', 'agent', 'partner', 'submitter', 'approver');

        return view('admin.properties.show', [
            'property' => $property,
            'inquiries' => $property->inquiries()->latest()->take(10)->get(),
            'appointments' => $property->appointments()->with('client')->latest()->take(10)->get(),
            'offers' => $property->offers()->with('client')->latest()->get(),
            'transactions' => $property->transactions()->with('client')->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('shared.property-form', $this->formData(new Property(['purpose' => 'sale', 'type' => 'house', 'status' => 'approved'])));
    }

    public function store(Request $request)
    {
        $extra = $this->adminFields($request);
        $property = $this->service->save($request, new Property, $extra + ($extra['status'] === 'approved' ? ['approved_by' => auth()->id(), 'approved_at' => now()] : []));

        return redirect()->route('admin.properties.show', $property)->with('success', 'Property created.');
    }

    public function edit(Property $property)
    {
        return view('shared.property-form', $this->formData($property));
    }

    public function update(Request $request, Property $property)
    {
        $extra = $this->adminFields($request);
        if ($extra['status'] === 'approved' && $property->status !== 'approved') {
            $extra += ['approved_by' => auth()->id(), 'approved_at' => now(), 'rejection_reason' => null];
        }
        $this->service->save($request, $property, $extra);

        return redirect()->route('admin.properties.show', $property)->with('success', 'Property updated.');
    }

    public function destroy(Property $property)
    {
        if ($property->transactions()->exists()) {
            return back()->with('error', '“'.$property->title.'” has deal records, so it cannot be deleted. Mark it sold or rented instead.');
        }
        $this->service->delete($property);

        return redirect()->route('admin.properties.index')->with('success', 'Property deleted.');
    }

    public function approve(Request $request, Property $property)
    {
        $property->update([
            'status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now(), 'rejection_reason' => null,
            'is_featured' => $request->boolean('is_featured', $property->is_featured),
            'commission_rate' => $request->input('commission_rate', $property->commission_rate),
        ]);

        alert_users([$property->submitted_by, $property->agent_id, $property->partner_id], 'Listing approved', '“'.$property->title.'” is now live on the marketplace.', route('properties.show', $property), 'patch-check', 'success');

        return back()->with('success', '"'.$property->title.'" approved and now live.');
    }

    public function reject(Request $request, Property $property)
    {
        $data = $request->validate(['rejection_reason' => ['required', 'string', 'max:255']]);
        $property->update(['status' => 'rejected'] + $data);

        alert_users([$property->submitted_by, $property->agent_id, $property->partner_id], 'Listing needs changes', '“'.$property->title.'”: '.$property->rejection_reason, null, 'exclamation-octagon', 'danger');

        return back()->with('success', 'Listing rejected. The submitter can see the reason and resubmit.');
    }

    public function feature(Property $property)
    {
        $property->update(['is_featured' => ! $property->is_featured]);

        return back()->with('success', $property->is_featured ? 'Marked as featured.' : 'Removed from featured.');
    }

    private function adminFields(Request $request): array
    {
        $data = $request->validate([
            'agent_id' => ['nullable', 'exists:users,id'],
            'partner_id' => ['nullable', 'exists:users,id'],
            'status' => ['required', Rule::in(Property::STATUSES)],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'is_featured' => ['nullable', 'boolean'],
        ]);
        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);

        return $data;
    }

    private function formData(Property $property): array
    {
        return [
            'property' => $property,
            'owners' => PropertyOwner::orderBy('full_name')->get(),
            'agents' => User::role('agent')->active()->orderBy('name')->get(),
            'partners' => User::role('partner')->orderBy('name')->get(),
        ];
    }
}
