<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UsersController extends Controller
{
    public function index(): View
    {
        $roles = collect();

        try {
            $roles = Role::orderBy('name')->get();
        } catch (\Throwable $e) {
            // Ditangani oleh async endpoint
        }

        return view('master.users.index', compact('roles'));
    }

    public function indexAsync(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $users = collect();
        $dbError = null;

        try {
            $query = User::with('roles')->orderBy('name');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            }

            if ($roleFilter === 'no_role') {
                $query->doesntHave('roles');
            } elseif ($roleFilter !== '') {
                $query->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
            }

            $users = $query->paginate($perPage)->withQueryString();
        } catch (\Throwable $e) {
            $dbError = 'Gagal memuat data user dari db_sdnprojectmanagement: '.$e->getMessage();
        }

        return view('master.users.index_async', compact('users', 'dbError'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:255|unique:db_sdnprojectmanagement.users,username',
            'email' => 'required|email|max:255|unique:db_sdnprojectmanagement.users,email',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string|exists:db_sdnprojectmanagement.roles,name',
        ]);

        try {
            $user = User::create([
                'name' => trim($validated['name']),
                'username' => ! empty($validated['username']) ? strtolower(trim($validated['username'])) : null,
                'email' => strtolower(trim($validated['email'])),
                'password' => Hash::make($validated['password']),
            ]);

            // Penjagaan 1 User = 1 Role
            $user->syncRoles(! empty($validated['role']) ? [$validated['role']] : []);

            return redirect()->route('master.users')->with('success', "User '{$user->name}' berhasil ditambahkan.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal menambah user: '.$e->getMessage());
        }
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:255|unique:db_sdnprojectmanagement.users,username,'.$user->id,
            'email' => 'required|email|max:255|unique:db_sdnprojectmanagement.users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'nullable|string|exists:db_sdnprojectmanagement.roles,name',
        ]);

        try {
            $payload = [
                'name' => trim($validated['name']),
                'username' => ! empty($validated['username']) ? strtolower(trim($validated['username'])) : null,
                'email' => strtolower(trim($validated['email'])),
            ];

            if (! empty($validated['password'])) {
                $payload['password'] = Hash::make($validated['password']);
            }

            $user->update($payload);

            // Penjagaan 1 User = 1 Role (otomatis mengganti role sebelumnya)
            $user->syncRoles(! empty($validated['role']) ? [$validated['role']] : []);

            return redirect()->route('master.users')->with('success', "User '{$user->name}' berhasil diperbarui.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui user: '.$e->getMessage());
        }
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri yang sedang login.');
        }

        try {
            $name = $user->name;
            $user->delete();

            return redirect()->route('master.users')->with('success', "User '{$name}' berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus user: '.$e->getMessage());
        }
    }
}
