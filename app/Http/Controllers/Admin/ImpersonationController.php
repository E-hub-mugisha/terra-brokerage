<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Super admin can sign in as any user to see and operate their room, then switch back. */
class ImpersonationController extends Controller
{
    public function start(Request $request, User $user)
    {
        abort_if($user->id === $request->user()->id, 422, 'You are already signed in as yourself.');
        abort_if($user->isSuperAdmin(), 403, 'You cannot sign in as another super admin.');
        abort_if($user->status === 'suspended', 422, 'Reactivate this account before signing in as it.');

        $request->session()->put('impersonator_id', $request->user()->id);
        Auth::login($user);

        return redirect()->route('dashboard')->with('success', 'You are now signed in as '.$user->name.'.');
    }

    public function stop(Request $request)
    {
        $impersonator = User::find($request->session()->pull('impersonator_id'));
        abort_unless($impersonator?->isSuperAdmin(), 403);

        $name = $request->user()->name;
        Auth::login($impersonator);

        return redirect()->route('admin.users.index')->with('success', 'Welcome back. You stopped acting as '.$name.'.');
    }
}
