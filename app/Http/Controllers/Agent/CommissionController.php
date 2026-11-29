<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use Illuminate\Http\Request;

class CommissionController extends Controller
{
    public function index(Request $request)
    {
        $base = Commission::where('user_id', $request->user()->id);

        return view('shared.commissions', [
            'commissions' => (clone $base)->with('transaction.property')->when($request->status, fn ($q, $v) => $q->where('status', $v))->latest()->paginate(15)->withQueryString(),
            'totals' => [
                'total' => (clone $base)->sum('amount'),
                'pending' => (clone $base)->where('status', 'pending')->sum('amount'),
                'approved' => (clone $base)->where('status', 'approved')->sum('amount'),
                'paid' => (clone $base)->where('status', 'paid')->sum('amount'),
            ],
            'showRoute' => $request->user()->isPartner() ? 'partner.transactions.show' : 'agent.transactions.show',
            'title' => $request->user()->isPartner() ? 'Partnership commissions' : 'My commissions',
        ]);
    }
}
