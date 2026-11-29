<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Agents, partners and admins move a deal through its stages. */
class TransactionUpdateController extends Controller
{
    public function __invoke(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        $allowed = $user->isAdmin()
            || $transaction->agent_id === $user->id
            || $transaction->partner_id === $user->id;
        abort_unless($allowed, 403);
        abort_if(in_array($transaction->status, ['completed', 'cancelled']) && ! $user->isAdmin(), 422, 'This transaction is closed.');

        $data = $request->validate([
            'status' => ['required', Rule::in(Transaction::STATUSES)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $transaction->advance($data['status'], $data['note'] ?? null, $user);

        foreach ($transaction->parties($user) as $party) {
            $url = match (true) {
                $party->isClient() => route('client.transactions.show', $transaction),
                $party->isPartner() => route('partner.transactions.show', $transaction),
                default => route('agent.transactions.show', $transaction),
            };
            alert_users($party, 'Deal '.$transaction->reference.' → '.label($data['status']), $data['note'] ?? $transaction->property->title, $url,
                $data['status'] === 'completed' ? 'check2-all' : 'arrow-repeat', $data['status'] === 'cancelled' ? 'danger' : ($data['status'] === 'completed' ? 'success' : 'navy'));
        }

        return back()->with('success', 'Transaction moved to "'.label($data['status']).'".'
            .($data['status'] === 'completed' ? ' Commissions have been generated.' : ''));
    }
}
