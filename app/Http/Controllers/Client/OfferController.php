<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Property;
use Illuminate\Http\Request;

class OfferController extends Controller
{
    public function index(Request $request)
    {
        $offers = $request->user()->clientOffers()->with('property.images', 'agent', 'transaction')->latest()->paginate(10);

        return view('client.offers', compact('offers'));
    }

    public function store(Request $request, Property $property)
    {
        abort_unless($property->status === 'approved', 404);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,mortgage,installments'],
            'message' => ['nullable', 'string', 'max:1000'],
        ]);

        $hasOpen = $request->user()->clientOffers()->where('property_id', $property->id)->whereIn('status', ['pending', 'countered'])->exists();
        if ($hasOpen) {
            return back()->with('error', 'You already have an open offer on this property.');
        }

        $offer = $request->user()->clientOffers()->create($data + [
            'property_id' => $property->id,
            'agent_id' => $property->agent_id ?? $property->partner_id,
        ]);

        alert_users($offer->agent_id, 'New offer received', $request->user()->name.' offered '.money($offer->amount).' for “'.$property->title.'”.',
            route($offer->agent?->isPartner() ? 'partner.offers.index' : 'agent.offers.index'), 'cash-coin', 'orange');

        AppointmentController::touchLead($request->user(), $property, 'negotiation');

        return redirect()->route('client.offers')->with('success', 'Offer submitted. You will be notified when the agent responds.');
    }

    public function withdraw(Request $request, Offer $offer)
    {
        abort_unless($offer->client_id === $request->user()->id && in_array($offer->status, ['pending', 'countered']), 403);
        $offer->update(['status' => 'withdrawn']);
        alert_users($offer->agent_id, 'Offer withdrawn', $request->user()->name.' withdrew their offer on “'.$offer->property->title.'”.', null, 'x-circle', 'danger');

        return back()->with('success', 'Offer withdrawn.');
    }

    public function acceptCounter(Request $request, Offer $offer)
    {
        abort_unless($offer->client_id === $request->user()->id && $offer->status === 'countered', 403);
        $offer->update(['amount' => $offer->counter_amount, 'status' => 'pending', 'response_note' => 'Client accepted the counter-offer.']);
        alert_users($offer->agent_id, 'Counter-offer accepted', $request->user()->name.' accepted '.money($offer->amount).' for “'.$offer->property->title.'”. Accept it to open the deal.',
            route($offer->agent?->isPartner() ? 'partner.offers.index' : 'agent.offers.index'), 'hand-thumbs-up', 'success');

        return back()->with('success', 'Counter-offer accepted. The agent will finalise and open the transaction.');
    }
}
