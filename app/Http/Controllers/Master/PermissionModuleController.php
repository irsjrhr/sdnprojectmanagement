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
    public function index(): View
    {
        return view('master.permission-module.index');
    }

    public function indexAsync(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $modules = collect();
        $dbError = null;

        try {
            $query = PermissionModule::withCount('permissions')->orderBy('name');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }

            $modules = $query->paginate($perPage)->withQueryString();
        } catch (\Throwable $e) {
            $dbError = 'Gagal memuat data permission module dari db_sdnprojectmanagement: '.$e->getMessage();
        }

        return view('master.permission-module.index_async', compact('modules', 'dbError'));
    }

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

    public function destroy(PermissionModule $permissionModule): RedirectResponse
    {
        $res = PermissionModuleFacade::execute('destroy', ['module_id' => $permissionModule->id]);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission-module')->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menghapus permission module.');
    }
}
