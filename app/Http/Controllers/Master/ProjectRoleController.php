<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\ProjectRoleFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectRoleController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman master Project Role.
     * @route GET /master/project-role (master.project-role)
     */
    public function index(): View
    {
        return view('master.project-role.index');
    }

    /**
     * Memuat partial HTML daftar Project Role secara asynchronous.
     * @route GET /master/project-role/async (master.project-role.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = ProjectRoleFacade::execute(
            'get_data',
            $request->only(['search', 'status', 'per_page', 'page']),
            recordLog: false
        );

        return view('master.project-role.index_async', [
            'roles' => $res['data']['roles'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat project role.'),
        ]);
    }

    /**
     * Menampilkan halaman pengaturan permission per module untuk suatu Project Role.
     * @route GET /master/project-role/{id}/createrolepermission (master.project-role.createrolepermission)
     */
    public function createRolePermission(string $id): View
    {
        $res = ProjectRoleFacade::execute('get_role_permissions', ['encrypted_id' => $id], recordLog: false);

        if (! ($res['success'] ?? false)) {
            abort(404, $res['message'] ?? 'Project Role tidak ditemukan.');
        }

        return view('master.project-role.create_role_permission', [
            'encryptedId' => $id,
            'role' => $res['data']['role'],
            'modules' => $res['data']['modules'] ?? collect(),
            'assignedIds' => $res['data']['assignedIds'] ?? [],
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan Project Role baru melalui ProjectRoleFacade.
     * @route POST /master/api-data/project-role (master.project-role.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'badge_class' => 'nullable|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $res = ProjectRoleFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.project-role', 'Gagal menambahkan Project Role.');
    }

    /**
     * Memperbarui data Project Role melalui ProjectRoleFacade.
     * @route PUT /master/api-data/project-role/{id} (master.project-role.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50',
            'name' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'badge_class' => 'nullable|string|max:120',
            'is_active' => 'nullable|boolean',
        ]);
        $validated['id'] = $id;
        $validated['is_active'] = $request->boolean('is_active');

        $res = ProjectRoleFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.project-role', 'Gagal memperbarui Project Role.');
    }

    /**
     * Menghapus Project Role melalui ProjectRoleFacade.
     * @route DELETE /master/api-data/project-role/{id} (master.project-role.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $res = ProjectRoleFacade::execute('destroy', ['id' => $id]);

        return $this->crudResponse($request, $res, 'master.project-role', 'Gagal menghapus Project Role.');
    }

    /**
     * Menyimpan perubahan permission Project Role per module atau keseluruhan.
     * @route POST /master/api-data/project-role/{id}/createrolepermission (master.project-role.sync-permission)
     */
    public function syncPermissions(Request $request, string $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_module_id' => 'nullable|integer',
            'permission_ids' => 'nullable|array',
            'permission_ids.*' => 'integer',
        ]);

        $res = ProjectRoleFacade::execute('sync_permissions', [
            'encrypted_id' => $id,
            'project_module_id' => (int) ($validated['project_module_id'] ?? 0),
            'permission_ids' => $validated['permission_ids'] ?? [],
        ]);

        return $this->crudResponse($request, $res, 'master.project-role.createrolepermission', 'Gagal memperbarui permission Project Role.', ['id' => $id]);
    }
}
