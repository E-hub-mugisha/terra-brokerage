<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $q = Transaction::with('property', 'client', 'agent', 'partner')
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->type, fn ($q, $v) => $q->where('type', $v))
            ->when($request->channel === 'partner', fn ($q) => $q->whereNotNull('partner_id'))
            ->when($request->channel === 'terra', fn ($q) => $q->whereNull('partner_id'))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('reference', 'like', "%$v%")->orWhereHas('property', fn ($p) => $p->where('title', 'like', "%$v%"))));

        return view('admin.transactions.index', [
            'transactions' => (clone $q)->latest()->paginate(20)->withQueryString(),
            'totals' => [
                'count' => (clone $q)->count(),
                'value' => (clone $q)->sum('amount'),
                'commission' => (clone $q)->sum('commission_amount'),
            ],
            'counts' => Transaction::selectRaw('status, count(*) c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function create()
    {
        return view('admin.transactions.create', [
            'properties' => Property::whereIn('status', ['approved'])->orderBy('title')->get(),
            'clients' => User::role('client')->orderBy('name')->get(),
            'agents' => User::whereIn('role', ['agent', 'partner'])->active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'client_id' => ['required', 'exists:users,id'],
            'agent_id' => ['nullable', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $property = Property::findOrFail($data['property_id']);
        $t = Transaction::create($data + [
            'agent_id' => $data['agent_id'] ?? $property->agent_id,
            'partner_id' => $property->partner_id,
            'type' => $property->purpose,
        ]);
        $t->updates()->create(['status' => 'initiated', 'note' => $data['notes'] ?? 'Transaction opened by admin.', 'user_id' => auth()->id()]);

        return redirect()->route('admin.transactions.show', $t)->with('success', 'Transaction created.');
    }

    public function show(Transaction $transaction)
    {
        $transaction->load('property.images', 'client', 'agent', 'partner', 'updates.user', 'commissions.user', 'offer');

        return view('shared.transaction-show', compact('transaction'));
    }
}
