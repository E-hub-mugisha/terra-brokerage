<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Commission;
use App\Models\Expense;
use App\Models\Subscription;
use App\Support\Charts;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FinanceController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->date('from') ?? now()->startOfYear();
        $to = ($request->date('to') ?? now())->endOfDay();
        $range = fn ($q, $col = 'created_at') => $q->whereBetween($col, [$from, $to]);

        $commissionRevenue = $range(Commission::where('beneficiary', 'company'))->sum('amount');
        $subscriptionRevenue = $range(Subscription::whereIn('status', ['active', 'expired']), 'starts_at')->sum('amount');
        $expenses = $range(Expense::query(), 'spent_on')->sum('amount');

        [$labels, $commMonthly] = Charts::monthlySeries(Commission::where('beneficiary', 'company'), 'amount');
        [, $subMonthly] = Charts::monthlySeries(Subscription::whereIn('status', ['active', 'expired']), 'amount', 12, 'starts_at');
        [, $expMonthly] = Charts::monthlySeries(Expense::query(), 'amount', 12, 'spent_on');

        return view('admin.finance', [
            'from' => $from, 'to' => $to,
            'summary' => [
                'commission' => $commissionRevenue,
                'subscriptions' => $subscriptionRevenue,
                'revenue' => $commissionRevenue + $subscriptionRevenue,
                'expenses' => $expenses,
                'net' => $commissionRevenue + $subscriptionRevenue - $expenses,
                'payable' => Commission::where('beneficiary', '!=', 'company')->where('status', '!=', 'paid')->sum('amount'),
                'paid' => $range(Commission::where('beneficiary', '!=', 'company')->where('status', 'paid'), 'paid_at')->sum('amount'),
            ],
            'chart' => Charts::multi($labels, ['Commission revenue' => $commMonthly, 'Subscriptions' => $subMonthly, 'Expenses' => $expMonthly]),
            'expenseChart' => Charts::doughnut($range(Expense::query(), 'spent_on')->selectRaw('category, SUM(amount) s')->groupBy('category')->pluck('s', 'category')->map(fn ($v) => (float) $v)->all()),
            'payouts' => Commission::with('user', 'transaction.property')->where('beneficiary', '!=', 'company')
                ->when($request->payout_status, fn ($q, $v) => $q->where('status', $v), fn ($q) => $q->where('status', '!=', 'paid'))
                ->latest()->paginate(10, ['*'], 'payouts')->withQueryString(),
            'expenseList' => Expense::with('recorder')->latest('spent_on')->paginate(10, ['*'], 'expenses')->withQueryString(),
        ]);
    }

    public function updateCommission(Request $request, Commission $commission)
    {
        $data = $request->validate(['status' => ['required', 'in:pending,approved,paid']]);
        $commission->update($data + ['paid_at' => $data['status'] === 'paid' ? now() : null]);

        return back()->with('success', 'Commission marked '.$data['status'].'.');
    }

    public function storeExpense(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'amount' => ['required', 'numeric', 'min:1'],
            'spent_on' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        Expense::create($data + ['recorded_by' => auth()->id()]);

        return back()->with('success', 'Expense recorded.');
    }

    public function destroyExpense(Expense $expense)
    {
        $expense->delete();

        return back()->with('success', 'Expense deleted.');
    }
}
