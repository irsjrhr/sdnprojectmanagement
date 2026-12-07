<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\MasterServices\FaceCade\ModuleFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Master Module beserta daftar App untuk filter dan form.
     */
    public function index(): View
    {
        $res = ModuleFacade::execute('get_filters', recordLog: false);
        $apps = $res['data']['apps'] ?? collect();

        return view('master.module.index', compact('apps'));
    }

    /**
     * Memuat partial HTML tabel daftar module secara asynchronous dengan filter pencarian, app, dan paginasi.
     */
    public function indexAsync(Request $request): View
    {
        $res = ModuleFacade::execute('get_data', $request->only(['search', 'app_id', 'per_page']), recordLog: false);

        return view('master.module.index_async', [
            'modules' => $res['data']['modules'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data module.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan data module baru melalui ModuleFacade.
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'app_id' => 'nullable|integer|exists:db_sdnprojectmanagement.app,id',
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.module,name',
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.module,slug',
            'description' => 'nullable|string|max:255',
        ]);

        $res = ModuleFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.module', 'Gagal menambah module.');
    }

    /**
     * Memvalidasi input dan memperbarui data module yang dipilih melalui ModuleFacade.
     */
    public function update(Request $request, Module $module): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'app_id' => 'nullable|integer|exists:db_sdnprojectmanagement.app,id',
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.module,name,'.$module->id,
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.module,slug,'.$module->id,
            'description' => 'nullable|string|max:255',
        ]);

        $validated['module_id'] = $module->id;
        $res = ModuleFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.module', 'Gagal memperbarui module.');
    }

    /**
     * Menghapus data module yang dipilih melalui ModuleFacade.
     */
    public function destroy(Request $request, Module $module): RedirectResponse|JsonResponse
    {
        $res = ModuleFacade::execute('destroy', ['module_id' => $module->id]);

        return $this->crudResponse($request, $res, 'master.module', 'Gagal menghapus module.');
    }
}
