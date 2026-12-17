<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\ProjectPermissionFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectPermissionController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman master Project Permission (dengan Permission Format Builder).
     * @route GET /master/project-permission (master.project-permission)
     */
    public function index(): View
    {
        $filters = ProjectPermissionFacade::execute('get_filters', recordLog: false);

        return view('master.project-permission.index', [
            'modules' => $filters['data']['modules'] ?? collect(),
        ]);
    }

    /**
     * Memuat partial HTML daftar Project Permission secara asynchronous.
     * @route GET /master/project-permission/async (master.project-permission.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = ProjectPermissionFacade::execute(
            'get_data',
            $request->only(['search', 'project_module_id', 'per_page', 'page']),
            recordLog: false
        );

        return view('master.project-permission.index_async', [
            'permissions' => $res['data']['permissions'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat project permission.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan Project Permission baru melalui ProjectPermissionFacade.
     * @route POST /master/api-data/project-permission (master.project-permission.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_module_id' => 'required|integer',
            'slug' => 'required|string|max:80',
            'name' => 'required|string|max:120',
            'group_name' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:255',
        ]);

        $res = ProjectPermissionFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.project-permission', 'Gagal menambahkan Project Permission.');
    }

    /**
     * Memperbarui Project Permission melalui ProjectPermissionFacade.
     * @route PUT /master/api-data/project-permission/{id} (master.project-permission.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'project_module_id' => 'required|integer',
            'slug' => 'required|string|max:80',
            'name' => 'required|string|max:120',
            'group_name' => 'nullable|string|max:60',
            'description' => 'nullable|string|max:255',
        ]);
        $validated['id'] = $id;

        $res = ProjectPermissionFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.project-permission', 'Gagal memperbarui Project Permission.');
    }

    /**
     * Menghapus Project Permission melalui ProjectPermissionFacade.
     * @route DELETE /master/api-data/project-permission/{id} (master.project-permission.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $res = ProjectPermissionFacade::execute('destroy', ['id' => $id]);

        return $this->crudResponse($request, $res, 'master.project-permission', 'Gagal menghapus Project Permission.');
    }
}
