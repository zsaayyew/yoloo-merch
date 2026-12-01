<?php

namespace App\Http\Controllers\Admin\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Account\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        return view('admin.users.index', [
            'users' => User::query()->with('role')->whereHas('role', fn ($query) => $query->where('name', Role::ADMIN))
                ->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', User::class);

        return view('admin.users.form', ['user' => new User]);
    }

    public function store(UserRequest $request, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('create', User::class);
        $adminRole = Role::query()->where('name', Role::ADMIN)->firstOrFail();
        $data = $request->validated();
        $data['role_id'] = $adminRole->id;
        $data['is_active'] = true;
        $user = User::create($data);
        $audit->log('user.admin_created', $user, null, ['email' => ['old' => null, 'new' => $user->email]]);

        return redirect()->route('admin.users.index')->with('success', 'Akun Admin berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);

        return view('admin.users.form', compact('user'));
    }

    public function update(UserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('update', $user);
        $before = ['name' => $user->name, 'email' => $user->email, 'is_active' => $user->is_active];
        $data = $request->safe()->only(['name', 'email', 'is_active']);
        if (filled($request->validated('password'))) $data['password'] = $request->validated('password');
        $user->update($data);
        $audit->log('user.admin_updated', $user, null, [
            'name' => ['old' => $before['name'], 'new' => $user->name],
            'email' => ['old' => $before['email'], 'new' => $user->email],
            'is_active' => ['old' => $before['is_active'], 'new' => $user->is_active],
        ]);

        return redirect()->route('admin.users.index')->with('success', 'Data akun Admin berhasil diperbarui.');
    }

    public function destroy(User $user, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('delete', $user);
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Akun yang sedang digunakan tidak dapat dinonaktifkan.');
        }

        $wasActive = $user->is_active;
        $user->update(['is_active' => false]);
        $audit->log('user.admin_deactivated', $user, null, ['is_active' => ['old' => $wasActive, 'new' => false]]);

        return redirect()->route('admin.users.index')->with('success', 'Akun Admin dinonaktifkan. Riwayat akun tetap tersimpan.');
    }
}
