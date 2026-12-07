<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\MasterServices\FaceCade\PermissionFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Master Permission beserta daftar modul untuk filter dan dropdown form.
     */
    public function index(): View
    {
        $res = PermissionFacade::execute('get_filters', recordLog: false);
        $modules = $res['data']['modules'] ?? collect();

        return view('master.permission.index', compact('modules'));
    }

    /**
     * Memuat partial HTML tabel daftar permission secara asynchronous dengan filter pencarian, modul, dan paginasi.
     */
    public function indexAsync(Request $request): View
    {
        $res = PermissionFacade::execute('get_data', $request->only(['search', 'module_id', 'per_page']), recordLog: false);

        return view('master.permission.index_async', [
            'permissions' => $res['data']['permissions'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data permission.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan data permission baru melalui PermissionFacade.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.permissions,name',
            'module_id' => 'nullable|integer|exists:db_sdnprojectmanagement.module,id',
            'guard_name' => 'nullable|string|max:50',
        ]);

        $res = PermissionFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.permission', 'Gagal menambah permission.');
    }

    /**
     * Memvalidasi input dan memperbarui data permission yang dipilih melalui PermissionFacade.
     */
    public function update(Request $request, Permission $permission): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.permissions,name,'.$permission->id,
            'module_id' => 'nullable|integer|exists:db_sdnprojectmanagement.module,id',
        ]);

        $validated['permission_id'] = $permission->id;
        $res = PermissionFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.permission', 'Gagal memperbarui permission.');
    }

    /**
     * Menghapus data permission yang dipilih melalui PermissionFacade.
     */
    public function destroy(Request $request, Permission $permission): RedirectResponse|JsonResponse
    {
        $res = PermissionFacade::execute('destroy', ['permission_id' => $permission->id]);

        return $this->crudResponse($request, $res, 'master.permission', 'Gagal menghapus permission.');
    }
}
