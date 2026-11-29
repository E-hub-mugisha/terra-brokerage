<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use Illuminate\Http\Request;

/** Clients rate the agent who handled a completed deal (one review per transaction). */
class ReviewController extends Controller
{
    public function store(Request $request, Transaction $transaction)
    {
        $user = $request->user();
        abort_unless($transaction->client_id === $user->id, 403);
        abort_unless($transaction->status === 'completed' && $transaction->agent_id, 422, 'You can review once the deal is completed.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1500'],
        ]);

        $transaction->review()->updateOrCreate([], $data + ['agent_id' => $transaction->agent_id, 'client_id' => $user->id]);

        alert_users($transaction->agent_id, 'New '.$data['rating'].'★ review', $user->name.': '.\Illuminate\Support\Str::limit($data['comment'] ?? 'No comment', 80),
            route('agents.show', $transaction->agent_id), 'star', 'orange');

        return back()->with('success', 'Thanks for rating your agent!');
    }
}
