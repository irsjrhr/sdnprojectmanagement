<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('master.role.index');
    }

    public function indexAsync(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $guard = trim((string) $request->query('guard', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $roles = collect();
        $dbError = null;

        try {
            $query = Role::withCount(['users', 'permissions'])->orderBy('name');

            if ($search !== '') {
                $query->where('name', 'like', "%{$search}%");
            }

            if ($guard !== '') {
                $query->where('guard_name', $guard);
            }

            $roles = $query->paginate($perPage)->withQueryString();
        } catch (\Throwable $e) {
            $dbError = 'Gagal memuat data role dari db_sdnprojectmanagement: '.$e->getMessage();
        }

        return view('master.role.index_async', compact('roles', 'dbError'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.roles,name',
            'guard_name' => 'nullable|string|max:50',
        ]);

        try {
            $role = Role::create([
                'name' => trim($validated['name']),
                'guard_name' => $validated['guard_name'] ?? 'web',
            ]);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return redirect()->route('master.role')->with('success', "Role '{$role->name}' berhasil ditambahkan.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal menambah role: '.$e->getMessage());
        }
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.roles,name,'.$role->id,
        ]);

        try {
            if (strtolower(trim($role->name)) === 'super admin') {
                return back()->with('error', "Nama role 'super admin' tidak dapat diubah.");
            }

            $role->update(['name' => trim($validated['name'])]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return redirect()->route('master.role')->with('success', "Role '{$role->name}' berhasil diperbarui.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui role: '.$e->getMessage());
        }
    }

    public function destroy(Role $role): RedirectResponse
    {
        if (strtolower(trim($role->name)) === 'super admin') {
            return back()->with('error', "Role 'super admin' tidak dapat dihapus.");
        }

        try {
            if ($role->users()->count() > 0) {
                return back()->with('error', "Role '{$role->name}' masih digunakan oleh user aktif.");
            }

            $roleName = $role->name;
            $role->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return redirect()->route('master.role')->with('success', "Role '{$roleName}' berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus role: '.$e->getMessage());
        }
    }

    /**
     * Menampilkan halaman pengaturan permission untuk role tertentu (URL terenkripsi).
     */
    public function createRolePermission(string $id): View|RedirectResponse
    {
        try {
            $roleId = Crypt::decrypt($id);
            $role = Role::findOrFail($roleId);
            $permissions = Permission::with('module')->orderBy('name')->get()->groupBy(function ($perm) {
                return $perm->module?->name ?? ucfirst(explode('.', $perm->name)[0] ?? 'General');
            });
            $rolePermissions = $role->permissions->pluck('name')->toArray();

            return view('master.role.create_role_permission', compact('role', 'permissions', 'rolePermissions'));
        } catch (\Throwable $e) {
            return redirect()->route('master.role')->with('error', 'Gagal membuka pengaturan permission role: '.$e->getMessage());
        }
    }

    /**
     * Menyimpan seluruh permission yang dipilih untuk role tertentu.
     */
    public function storeRolePermission(Request $request, string $id): RedirectResponse|JsonResponse
    {
        try {
            $roleId = Crypt::decrypt($id);
            $role = Role::findOrFail($roleId);
            $permissions = $request->input('permission', []);

            $role->syncPermissions(is_array($permissions) ? $permissions : []);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Seluruh permission untuk role '{$role->name}' berhasil disimpan.",
                ]);
            }

            return back()->with('success', "Seluruh permission untuk role '{$role->name}' berhasil disimpan.");
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menyimpan permission: '.$e->getMessage(),
                ], 500);
            }

            return back()->with('error', 'Gagal menyimpan permission: '.$e->getMessage());
        }
    }
}
