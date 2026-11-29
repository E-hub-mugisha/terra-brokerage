<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Offer;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfferController extends Controller
{
    public function index(Request $request)
    {
        $offers = $request->user()->agentOffers()->with('property', 'client', 'transaction')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->orderByRaw("FIELD(status, 'pending', 'countered', 'accepted', 'rejected', 'withdrawn')")->latest()->paginate(15)->withQueryString();

        return view('shared.offers', compact('offers'));
    }

    /** Accept (opens a transaction), reject or counter a client's offer. */
    public function respond(Request $request, Offer $offer)
    {
        $user = $request->user();
        abort_unless($offer->agent_id === $user->id, 403);
        abort_unless(in_array($offer->status, ['pending', 'countered']), 422, 'This offer is closed.');

        $data = $request->validate([
            'action' => ['required', 'in:accept,reject,counter'],
            'counter_amount' => ['required_if:action,counter', 'nullable', 'numeric', 'min:1'],
            'response_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['action'] === 'counter') {
            $offer->update(['status' => 'countered', 'counter_amount' => $data['counter_amount'], 'response_note' => ($data['response_note'] ?? null)]);
            alert_users($offer->client_id, 'You received a counter-offer', money($offer->counter_amount).' for “'.$offer->property->title.'”.', route('client.offers'), 'arrow-left-right', 'orange');

            return back()->with('success', 'Counter-offer sent to the client.');
        }

        if ($data['action'] === 'reject') {
            $offer->update(['status' => 'rejected', 'response_note' => ($data['response_note'] ?? null)]);
            alert_users($offer->client_id, 'Offer declined', 'Your offer on “'.$offer->property->title.'” was declined.'.(($data['response_note'] ?? null) ? ' '.($data['response_note'] ?? null) : ''), route('client.offers'), 'x-circle', 'danger');

            return back()->with('success', 'Offer rejected.');
        }

        $transaction = self::acceptOffer($offer, $user, $data['response_note'] ?? null);
        alert_users($offer->client_id, 'Offer accepted', 'Your offer of '.money($offer->amount).' on “'.$offer->property->title.'” was accepted. Deal '.$transaction->reference.' is open.',
            route('client.transactions.show', $transaction), 'trophy', 'success');

        return redirect()->route($user->isPartner() ? 'partner.transactions.show' : 'agent.transactions.show', $transaction)
            ->with('success', 'Offer accepted — transaction '.$transaction->reference.' opened.');
    }

    public static function acceptOffer(Offer $offer, $by, ?string $note): Transaction
    {
        return DB::transaction(function () use ($offer, $by, $note) {
            $offer->update(['status' => 'accepted', 'response_note' => $note]);
            // Other open offers on the same property are declined automatically.
            Offer::where('property_id', $offer->property_id)->whereKeyNot($offer->id)->whereIn('status', ['pending', 'countered'])
                ->update(['status' => 'rejected', 'response_note' => 'Another offer was accepted.']);

            $property = $offer->property;
            $transaction = Transaction::create([
                'property_id' => $property->id,
                'client_id' => $offer->client_id,
                'agent_id' => $property->agent_id ?? $by->id,
                'partner_id' => $property->partner_id,
                'offer_id' => $offer->id,
                'type' => $property->purpose,
                'amount' => $offer->amount,
                'commission_rate' => $property->commission_rate,
            ]);
            $transaction->updates()->create(['status' => 'initiated', 'note' => 'Offer of '.money($offer->amount).' accepted. Deal opened.', 'user_id' => $by->id]);

            Lead::where('client_id', $offer->client_id)->where('property_id', $property->id)->update(['status' => 'won']);

            return $transaction;
        });
    }
}
