<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PermissionModule;
use App\Services\MasterServices\FaceCade\PermissionModuleFacade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionModuleController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Master Permission Module.
     */
    public function index(): View
    {
        return view('master.permission-module.index');
    }

    /**
     * Memuat partial HTML tabel daftar permission module secara asynchronous dengan filter pencarian dan paginasi.
     */
    public function indexAsync(Request $request): View
    {
        $res = PermissionModuleFacade::execute('get_data', $request->only(['search', 'per_page']), recordLog: false);

        return view('master.permission-module.index_async', [
            'modules' => $res['data']['modules'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data permission module.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan data permission module baru melalui PermissionModuleFacade.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.permission_module,name',
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.permission_module,slug',
            'description' => 'nullable|string|max:255',
        ]);

        $res = PermissionModuleFacade::execute('store', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission-module')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal menambah permission module.');
    }

    /**
     * Memvalidasi input dan memperbarui data permission module yang dipilih melalui PermissionModuleFacade.
     */
    public function update(Request $request, PermissionModule $permissionModule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.permission_module,name,'.$permissionModule->id,
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.permission_module,slug,'.$permissionModule->id,
            'description' => 'nullable|string|max:255',
        ]);

        $validated['module_id'] = $permissionModule->id;
        $res = PermissionModuleFacade::execute('update', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission-module')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal memperbarui permission module.');
    }

    /**
     * Menghapus data permission module yang dipilih melalui PermissionModuleFacade.
     */
    public function destroy(PermissionModule $permissionModule): RedirectResponse
    {
        $res = PermissionModuleFacade::execute('destroy', ['module_id' => $permissionModule->id]);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission-module')->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menghapus permission module.');
    }
}
