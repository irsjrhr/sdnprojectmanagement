<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\App;
use App\Services\MasterServices\FaceCade\AppFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Master App Management.
     * @route GET /master/app (master.app)
     */
    public function index(): View
    {
        return view('master.app.index');
    }

    /**
     * Memuat partial HTML tabel daftar app secara asynchronous dengan filter pencarian, status, dan paginasi.
     * @route GET /master/app/async (master.app.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = AppFacade::execute('get_data', $request->only(['search', 'status', 'per_page']), recordLog: false);

        return view('master.app.index_async', [
            'apps' => $res['data']['apps'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data app.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan data app baru melalui AppFacade.
     * @route POST /master/api-data/app (master.app.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.app,name',
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.app,slug',
            'description' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $res = AppFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.app', 'Gagal menambah app.');
    }

    /**
     * Memvalidasi input dan memperbarui data app yang dipilih melalui AppFacade.
     * @route PUT /master/api-data/app/{app} (master.app.update)
     */
    public function update(Request $request, App $app): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.app,name,'.$app->id,
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.app,slug,'.$app->id,
            'description' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['app_id'] = $app->id;
        $validated['is_active'] = $request->boolean('is_active');
        $res = AppFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.app', 'Gagal memperbarui app.');
    }

    /**
     * Menghapus data app yang dipilih melalui AppFacade.
     * @route DELETE /master/api-data/app/{app} (master.app.destroy)
     */
    public function destroy(Request $request, App $app): RedirectResponse|JsonResponse
    {
        $res = AppFacade::execute('destroy', ['app_id' => $app->id]);

        return $this->crudResponse($request, $res, 'master.app', 'Gagal menghapus app.');
    }
}
