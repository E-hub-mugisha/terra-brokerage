<?php

namespace App\Http\Controllers\Partner;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $partner = $request->user();
        $base = Transaction::where('partner_id', $partner->id);

        return view('shared.transactions-index', [
            'transactions' => (clone $base)->with('property', 'client', 'agent')->when($request->status, fn ($q, $v) => $q->where('status', $v))->latest()->paginate(15)->withQueryString(),
            'properties' => $partner->partnerProperties()->where('status', 'approved')->get(),
            'clients' => User::role('client')->orderBy('name')->get(),
            'totals' => [
                'open' => (clone $base)->whereNotIn('status', ['completed', 'cancelled'])->sum('amount'),
                'closed' => (clone $base)->where('status', 'completed')->sum('amount'),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $partner = $request->user();
        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'client_id' => ['required', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $property = Property::findOrFail($data['property_id']);
        abort_unless($property->partner_id === $partner->id, 403);

        $t = Transaction::create($data + [
            'agent_id' => $property->agent_id ?? $partner->id, 'partner_id' => $partner->id,
            'type' => $property->purpose, 'commission_rate' => $property->commission_rate,
        ]);
        $t->updates()->create(['status' => 'initiated', 'note' => $data['notes'] ?? 'Transaction opened by partner.', 'user_id' => $partner->id]);

        return redirect()->route('partner.transactions.show', $t)->with('success', 'Transaction opened.');
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->partner_id === $request->user()->id, 403);
        $transaction->load('property.images', 'client', 'agent', 'partner', 'updates.user', 'commissions.user');

        return view('shared.transaction-show', compact('transaction'));
    }
}
