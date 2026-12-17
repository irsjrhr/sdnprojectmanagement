<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Services\MasterServices\FaceCade\ProjectModuleFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectModuleController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman master Project Module.
     * @route GET /master/project-module (master.project-module)
     */
    public function index(): View
    {
        return view('master.project-module.index');
    }

    /**
     * Memuat partial HTML daftar Project Module secara asynchronous.
     * @route GET /master/project-module/async (master.project-module.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = ProjectModuleFacade::execute(
            'get_data',
            $request->only(['search', 'status', 'per_page', 'page']),
            recordLog: false
        );

        return view('master.project-module.index_async', [
            'modules' => $res['data']['modules'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat project module.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menambahkan Project Module baru melalui ProjectModuleFacade.
     * @route POST /master/api-data/project-module (master.project-module.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'nullable|string|max:60',
            'icon' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $res = ProjectModuleFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.project-module', 'Gagal menambahkan Project Module.');
    }

    /**
     * Memperbarui Project Module melalui ProjectModuleFacade.
     * @route PUT /master/api-data/project-module/{id} (master.project-module.update)
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:60',
            'icon' => 'nullable|string|max:80',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        $validated['id'] = $id;
        $validated['is_active'] = $request->boolean('is_active');

        $res = ProjectModuleFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.project-module', 'Gagal memperbarui Project Module.');
    }

    /**
     * Menghapus Project Module melalui ProjectModuleFacade.
     * @route DELETE /master/api-data/project-module/{id} (master.project-module.destroy)
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        $res = ProjectModuleFacade::execute('destroy', ['id' => $id]);

        return $this->crudResponse($request, $res, 'master.project-module', 'Gagal menghapus Project Module.');
    }
}
