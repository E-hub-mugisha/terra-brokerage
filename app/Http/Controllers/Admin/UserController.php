<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('partner')
            ->when($request->role, fn ($q, $v) => $q->where('role', $v))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->latest()->paginate(20)->withQueryString();

        $counts = User::selectRaw('role, count(*) c')->groupBy('role')->pluck('c', 'role');

        return view('admin.users.index', compact('users', 'counts'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'agent', 'status' => 'active', 'commission_rate' => 40]), 'partners' => User::role('partner')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['email_verified_at'] = now();
        $user = User::create($data);
        if ($user->isClient()) {
            $user->clientProfile()->create([]);
        }

        return redirect()->route('admin.users.index')->with('success', label($user->role).' account created for '.$user->name.'.');
    }

    public function edit(User $user)
    {
        return view('admin.users.form', ['user' => $user, 'partners' => User::role('partner')->whereKeyNot($user->id)->get()]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', Password::defaults()],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }
        if ($user->id === auth()->id()) {
            unset($data['role'], $data['status']); // never lock yourself out
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function status(Request $request, User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot change your own status.');
        $request->validate(['status' => ['required', 'in:active,pending,suspended']]);
        $user->update(['status' => $request->status]);

        return back()->with('success', $user->name.' is now '.$request->status.'.');
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot delete yourself.');
        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'role' => ['required', Rule::in(User::ROLES)],
            'status' => ['required', 'in:active,pending,suspended'],
            'partner_id' => ['nullable', 'exists:users,id'],
            'company_name' => ['nullable', 'string', 'max:160'],
            'license_no' => ['nullable', 'string', 'max:60'],
            'specialization' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:120'],
            'commission_rate' => ['required', 'numeric', 'between:0,100'],
            'bio' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
