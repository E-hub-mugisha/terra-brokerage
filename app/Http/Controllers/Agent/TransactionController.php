<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $agent = $request->user();
        $transactions = $agent->agentTransactions()->with('property', 'client')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->latest()->paginate(15)->withQueryString();

        return view('shared.transactions-index', [
            'transactions' => $transactions,
            'properties' => $agent->agentProperties()->where('status', 'approved')->get(),
            'clients' => ClientController::clientQuery($agent)->orderBy('name')->get(),
            'totals' => [
                'open' => $agent->agentTransactions()->whereNotIn('status', ['completed', 'cancelled'])->sum('amount'),
                'closed' => $agent->agentTransactions()->where('status', 'completed')->sum('amount'),
            ],
        ]);
    }

    /** Record a deal negotiated offline. */
    public function store(Request $request)
    {
        $agent = $request->user();
        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'client_id' => ['required', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $property = Property::findOrFail($data['property_id']);
        abort_unless($property->agent_id === $agent->id, 403);
        abort_unless(User::whereKey($data['client_id'])->where('role', 'client')->exists(), 422);

        $t = Transaction::create($data + [
            'agent_id' => $agent->id, 'partner_id' => $property->partner_id,
            'type' => $property->purpose, 'commission_rate' => $property->commission_rate,
        ]);
        $t->updates()->create(['status' => 'initiated', 'note' => $data['notes'] ?? 'Transaction opened by agent.', 'user_id' => $agent->id]);

        return redirect()->route('agent.transactions.show', $t)->with('success', 'Transaction opened.');
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->agent_id === $request->user()->id, 403);
        $transaction->load('property.images', 'client', 'agent', 'partner', 'updates.user', 'commissions.user');

        return view('shared.transaction-show', compact('transaction'));
    }
}
