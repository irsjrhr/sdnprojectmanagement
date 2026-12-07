<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\MasterServices\FaceCade\UserFacade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $res = UserFacade::execute('store', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.users')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal menambah user.');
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

        $validated['user_id'] = $user->id;
        $res = UserFacade::execute('update', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.users')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal memperbarui user.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $res = UserFacade::execute('destroy', [
            'user_id' => $user->id,
            'actor_id' => auth()->id(),
        ]);

        return ($res['success'] ?? false)
            ? redirect()->route('master.users')->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menghapus user.');
    }
}
