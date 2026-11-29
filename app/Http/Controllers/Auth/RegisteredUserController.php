<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('price')->get(),
        ]);
    }

    /**
     * Public sign-up: clients (buyers/renters) or independent partners (subscription).
     * Agents are created by admins or by partners (subcontractors).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'account_type' => ['required', 'in:client,partner'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:30'],
            'company_name' => ['required_if:account_type,partner', 'nullable', 'string', 'max:160'],
            'plan_id' => ['required_if:account_type,partner', 'nullable', 'exists:subscription_plans,id'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = DB::transaction(function () use ($request) {
            $isPartner = $request->account_type === 'partner';

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'role' => $request->account_type,
                'company_name' => $isPartner ? $request->company_name : null,
                'status' => $isPartner ? 'pending' : 'active',
                'commission_rate' => $isPartner ? 100 : 0,
                'password' => Hash::make($request->password),
            ]);

            if ($isPartner) {
                $plan = SubscriptionPlan::findOrFail($request->plan_id);
                $user->subscriptions()->create(['subscription_plan_id' => $plan->id, 'amount' => $plan->price, 'status' => 'pending']);
            } else {
                $user->clientProfile()->create([]);
                // Link any referral / inquiry leads captured before the client signed up.
                \App\Models\Lead::whereNull('client_id')->where('email', $user->email)->update(['client_id' => $user->id]);
            }

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
