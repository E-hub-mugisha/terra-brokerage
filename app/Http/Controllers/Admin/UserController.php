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
            ->when($request->kind === 'independent', fn ($q) => $q->where('role', 'agent')->whereNull('partner_id')->where('is_independent', true))
            ->when($request->status, fn ($q, $v) => $q->where('status', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('email', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->latest()->paginate(20)->withQueryString();

        $counts = User::selectRaw('role, count(*) c')->groupBy('role')->pluck('c', 'role');

        return view('admin.users.index', compact('users', 'counts'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'agent', 'status' => 'active', 'commission_rate' => 40, 'auto_publish' => true]), 'partners' => User::role('partner')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules() + [
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
        ]);
        $this->guardRole($data['role']);
        $data = $this->applyFlags($request, $data, new User);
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
        $this->guardTarget($user);

        return view('admin.users.form', ['user' => $user, 'partners' => User::role('partner')->whereKeyNot($user->id)->get()]);
    }

    public function update(Request $request, User $user)
    {
        $this->guardTarget($user);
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
        } else {
            $this->guardRole($data['role']);
        }
        $data = $this->applyFlags($request, $data, $user);
        if ($user->isSuperAdmin() && (($data['role'] ?? 'admin') !== 'admin' || ! $data['is_super_admin'] || ($data['status'] ?? 'active') !== 'active')) {
            $this->guardLastSuperAdmin($user);
        }
        $user->update($data);

        return redirect()->route('admin.users.index')->with('success', 'User updated.');
    }

    public function status(Request $request, User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot change your own status.');
        $this->guardTarget($user);
        $request->validate(['status' => ['required', 'in:active,pending,suspended']]);
        if ($request->status !== 'active') {
            $this->guardLastSuperAdmin($user);
        }
        $user->update(['status' => $request->status]);

        return back()->with('success', $user->name.' is now '.$request->status.'.');
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, 'You cannot delete yourself.');
        $this->guardTarget($user);
        $this->guardLastSuperAdmin($user);
        $user->delete();

        return back()->with('success', 'User deleted.');
    }

    /** Only the super admin manages admin accounts. */
    private function guardTarget(User $user): void
    {
        abort_if($user->isAdmin() && $user->id !== auth()->id() && ! auth()->user()->isSuperAdmin(), 403, 'Only the super admin can manage admin accounts.');
    }

    private function guardRole(string $role): void
    {
        abort_if($role === 'admin' && ! auth()->user()->isSuperAdmin(), 403, 'Only the super admin can create admin accounts.');
    }

    /** The platform must always keep at least one active super admin. */
    private function guardLastSuperAdmin(User $user): void
    {
        if ($user->isSuperAdmin()) {
            $others = User::role('admin')->where('is_super_admin', true)->active()->whereKeyNot($user->id)->exists();
            abort_unless($others, 422, 'This is the only super admin. Promote another admin to super admin first.');
        }
    }

    /**
     * Super-admin-only switches: super admin, independent agent, auto-publish.
     * Other admins cannot change them, so existing values are kept.
     */
    private function applyFlags(Request $request, array $data, User $user): array
    {
        $role = $data['role'] ?? $user->role;
        if (auth()->user()->isSuperAdmin()) {
            $data['is_super_admin'] = $role === 'admin' && ($request->boolean('is_super_admin') || $user->id === auth()->id());
            $data['is_independent'] = $role === 'agent' && $request->boolean('is_independent');
            $data['auto_publish'] = in_array($role, ['partner', 'agent'], true) && $request->boolean('auto_publish');
        } else {
            $data['is_super_admin'] = (bool) $user->is_super_admin;
            $data['is_independent'] = $role === 'agent' && (bool) $user->is_independent;
            $data['auto_publish'] = (bool) $user->auto_publish;
        }
        if ($data['is_independent']) {
            $data['partner_id'] = null; // an independent agent works for nobody
        }

        return $data;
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
