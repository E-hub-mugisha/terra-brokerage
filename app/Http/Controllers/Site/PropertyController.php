<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->only(['q', 'type', 'purpose', 'district', 'min_price', 'max_price', 'bedrooms']);

        $sort = $request->input('sort', 'latest');
        $view = $request->input('view') === 'map' ? 'map' : 'grid';

        // Map view plots every match (capped) instead of one page.
        $markers = $view === 'map'
            ? Property::published()->with('images')->filter($filters)->latest()->take(300)->get()->map->toMapMarker()->filter()->values()
            : collect();

        $properties = Property::published()->with('images')->filter($filters)
            ->when($sort === 'price_asc', fn ($q) => $q->orderBy('price'))
            ->when($sort === 'price_desc', fn ($q) => $q->orderByDesc('price'))
            ->when($sort === 'popular', fn ($q) => $q->orderByDesc('views'))
            ->when($sort === 'latest', fn ($q) => $q->latest())
            ->paginate(12)->withQueryString();

        return view('site.properties.index', compact('properties', 'filters', 'sort', 'view', 'markers'));
    }

    public function show(Property $property)
    {
        abort_unless($property->status === 'approved' || auth()->user()?->isAdmin()
            || in_array(auth()->id(), [$property->agent_id, $property->partner_id], true), 404);

        $property->increment('views');
        $property->load(['images', 'agent', 'partner']);

        $similar = Property::published()->with('images')->whereKeyNot($property->id)
            ->where(fn ($q) => $q->where('type', $property->type)->orWhere('district', $property->district))
            ->take(3)->get();

        $contact = $property->contact_person;

        return view('site.properties.show', [
            'property' => $property,
            'similar' => $similar,
            'saved' => auth()->user()?->hasSaved($property) ?? false,
            'marker' => $property->toMapMarker(),
            'rating' => $contact?->ratingSummary(),
            'inCompare' => in_array($property->id, CompareController::ids(), true),
            'mortgageRate' => (float) setting('mortgage_rate', 16),
        ]);
    }

    public function inquire(Request $request, Property $property)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'phone' => ['required', 'string', 'max:30'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $assignee = $property->agent_id ?? $property->partner_id;

        Inquiry::create($data + [
            'property_id' => $property->id,
            'user_id' => $request->user()?->id,
            'type' => 'property',
            'subject' => 'Inquiry about '.$property->title,
            'assigned_to' => $assignee,
        ]);

        // Every inquiry also becomes a lead in the CRM pipeline.
        Lead::create([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
            'source' => 'inquiry', 'interest' => $property->purpose === 'rent' ? 'rent' : 'buy',
            'property_type' => $property->type, 'preferred_location' => $property->district,
            'budget' => $property->price, 'property_id' => $property->id,
            'client_id' => $request->user()?->isClient() ? $request->user()->id : null,
            'assigned_to' => $property->agent_id, 'partner_id' => $property->partner_id,
            'notes' => $data['message'],
        ]);

        alert_users($assignee ?: admins(), 'New inquiry', $data['name'].' asked about “'.$property->title.'”.', null, 'chat-dots', 'orange');

        return back()->with('success', 'Your inquiry has been sent. The listing agent will contact you shortly.');
    }
}
