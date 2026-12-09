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
     * @route GET /master/module (master.module)
     */
    public function index(): View
    {
        $res = ModuleFacade::execute('get_filters', recordLog: false);
        $apps = $res['data']['apps'] ?? collect();

        return view('master.module.index', compact('apps'));
    }

    /**
     * Memuat partial HTML tabel daftar module secara asynchronous dengan filter pencarian, app, dan paginasi.
     * @route GET /master/module/async (master.module.async)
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
     * @route POST /master/api-data/module (master.module.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate($this->moduleValidationRules($request));

        $res = ModuleFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.module', 'Gagal menambah module.');
    }

    /**
     * Memvalidasi input dan memperbarui data module yang dipilih melalui ModuleFacade.
     * @route PUT /master/api-data/module/{module} (master.module.update)
     */
    public function update(Request $request, Module $module): RedirectResponse|JsonResponse
    {
        $validated = $request->validate($this->moduleValidationRules($request, $module->id));

        $validated['module_id'] = $module->id;
        $res = ModuleFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.module', 'Gagal memperbarui module.');
    }

    /**
     * Menghapus data module yang dipilih melalui ModuleFacade.
     * @route DELETE /master/api-data/module/{module} (master.module.destroy)
     */
    public function destroy(Request $request, Module $module): RedirectResponse|JsonResponse
    {
        $res = ModuleFacade::execute('destroy', ['module_id' => $module->id]);

        return $this->crudResponse($request, $res, 'master.module', 'Gagal menghapus module.');
    }

    /**
     * Menyusun aturan validasi Module dengan keunikan name & slug per app_id.
     *
     * @return array<string, mixed>
     */
    private function moduleValidationRules(Request $request, ?int $ignoreId = null): array
    {
        $appId = $request->filled('app_id') ? (int) $request->input('app_id') : null;

        $uniquePerApp = function (string $column, string $label) use ($appId, $ignoreId): \Closure {
            return function (string $attribute, mixed $value, \Closure $fail) use ($column, $label, $appId, $ignoreId): void {
                $normalized = trim((string) $value);
                if ($normalized === '') {
                    return;
                }

                $query = Module::whereRaw("LOWER({$column}) = ?", [strtolower($normalized)])
                    ->when($appId === null, fn ($q) => $q->whereNull('app_id'), fn ($q) => $q->where('app_id', $appId));

                if ($ignoreId !== null) {
                    $query->where('id', '!=', $ignoreId);
                }

                if ($query->exists()) {
                    $fail("{$label} module '{$normalized}' sudah digunakan pada App yang dipilih.");
                }
            };
        };

        return [
            'app_id' => 'nullable|integer|exists:db_sdnprojectmanagement.app,id',
            'name' => ['required', 'string', 'max:100', $uniquePerApp('name', 'Nama')],
            'slug' => ['nullable', 'string', 'max:100', $uniquePerApp('slug', 'Slug')],
            'description' => 'nullable|string|max:255',
        ];
    }
}
