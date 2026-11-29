<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $transactions = $request->user()->clientTransactions()->with('property.images', 'agent')->latest()->paginate(10);

        return view('client.transactions', compact('transactions'));
    }

    public function show(Request $request, Transaction $transaction)
    {
        abort_unless($transaction->client_id === $request->user()->id, 403);
        $transaction->load('property.images', 'agent', 'partner', 'updates.user');

        return view('client.transaction-show', compact('transaction'));
    }
}
