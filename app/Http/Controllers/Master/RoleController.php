<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\MasterServices\FaceCade\RoleFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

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

        $res = RoleFacade::execute('store', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.role')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal menambah role.');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.roles,name,'.$role->id,
        ]);

        $validated['role_id'] = $role->id;
        $res = RoleFacade::execute('update', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.role')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal memperbarui role.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        $res = RoleFacade::execute('destroy', ['role_id' => $role->id]);

        return ($res['success'] ?? false)
            ? redirect()->route('master.role')->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menghapus role.');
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
     * Menyimpan seluruh permission yang dipilih untuk role tertentu melalui RoleFacade.
     */
    public function storeRolePermission(Request $request, string $id): RedirectResponse|JsonResponse
    {
        try {
            $roleId = Crypt::decrypt($id);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'ID role tidak valid.'], 400);
            }

            return back()->with('error', 'ID role tidak valid.');
        }

        $res = RoleFacade::execute('storeRolePermission', [
            'role_id' => $roleId,
            'permissions' => $request->input('permission', []),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $res['success'] ?? false,
                'message' => $res['message'] ?? 'Gagal menyimpan permission.',
            ], $res['http_status'] ?? 200);
        }

        return ($res['success'] ?? false)
            ? back()->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menyimpan permission.');
    }

    /**
     * Menyimpan permission untuk 1 card/module tertentu saja melalui RoleFacade.
     */
    public function storeGroupRolePermission(Request $request, string $id): RedirectResponse|JsonResponse
    {
        try {
            $roleId = Crypt::decrypt($id);
        } catch (\Throwable $e) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'ID role tidak valid.'], 400);
            }

            return back()->with('error', 'ID role tidak valid.');
        }

        $res = RoleFacade::execute('storeGroupRolePermission', [
            'role_id' => $roleId,
            'group_name' => $request->input('group_name', 'Module'),
            'group_permissions' => $request->input('group_permissions', []),
            'selected_permissions' => $request->input('selected_permissions', []),
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $res['success'] ?? false,
                'message' => $res['message'] ?? 'Gagal menyimpan permission modul.',
            ], $res['http_status'] ?? 200);
        }

        return ($res['success'] ?? false)
            ? back()->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menyimpan permission modul.');
    }
}
