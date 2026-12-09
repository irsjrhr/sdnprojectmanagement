<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Services\MasterServices\FaceCade\RoleFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class RoleController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Master Role.
     * @route GET /master/role (master.role)
     */
    public function index(): View
    {
        return view('master.role.index');
    }

    /**
     * Memuat partial HTML tabel daftar role secara asynchronous dengan filter pencarian, guard, dan paginasi.
     * @route GET /master/role/async (master.role.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = RoleFacade::execute('get_data', $request->only(['search', 'guard', 'per_page']), recordLog: false);

        return view('master.role.index_async', [
            'roles' => $res['data']['roles'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data role.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan data role baru melalui RoleFacade.
     * @route POST /master/api-data/role (master.role.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.roles,name',
            'guard_name' => 'nullable|string|max:50',
        ]);

        $res = RoleFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.role', 'Gagal menambah role.');
    }

    /**
     * Memvalidasi input dan memperbarui nama role yang dipilih melalui RoleFacade.
     * @route PUT /master/api-data/role/{role} (master.role.update)
     */
    public function update(Request $request, Role $role): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.roles,name,'.$role->id,
        ]);

        $validated['role_id'] = $role->id;
        $res = RoleFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.role', 'Gagal memperbarui role.');
    }

    /**
     * Menghapus data role yang dipilih melalui RoleFacade.
     * @route DELETE /master/api-data/role/{role} (master.role.destroy)
     */
    public function destroy(Request $request, Role $role): RedirectResponse|JsonResponse
    {
        $res = RoleFacade::execute('destroy', ['role_id' => $role->id]);

        return $this->crudResponse($request, $res, 'master.role', 'Gagal menghapus role.');
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Halaman Terpisah Pengaturan Role Permission)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pengaturan permission untuk role tertentu (URL terenkripsi).
     * @route GET /master/role/{id}/createrolepermission (master.role.createrolepermission)
     */
    public function createRolePermission(string $id): View|RedirectResponse
    {
        $res = RoleFacade::execute('get_role_permission_data', ['encrypted_id' => $id], recordLog: false);

        if (! ($res['success'] ?? false)) {
            return redirect()->route('master.role')->with('error', $res['message'] ?? 'Gagal membuka pengaturan permission role.');
        }

        return view('master.role.create_role_permission', [
            'role' => $res['data']['role'],
            'permissions' => $res['data']['permissions'],
            'permissionsByApp' => $res['data']['permissionsByApp'] ?? collect(),
            'rolePermissions' => $res['data']['rolePermissions'],
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Role Permission via 3-Tier Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menyimpan seluruh permission yang dipilih untuk role tertentu melalui RoleFacade.
     * @route POST /master/api-data/role/{id}/storerolepermission (master.role.storerolepermission)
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
     * @route POST /master/api-data/role/{id}/storegrouprolepermission (master.role.storegrouprolepermission)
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
