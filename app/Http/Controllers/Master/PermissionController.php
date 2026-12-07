<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\PermissionModule;
use App\Services\MasterServices\FaceCade\PermissionFacade;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PermissionController extends Controller
{
    public function index(): View
    {
        $modules = collect();

        try {
            $modules = PermissionModule::orderBy('name')->get();
        } catch (\Throwable $e) {
            // Ditangani oleh async endpoint
        }

        return view('master.permission.index', compact('modules'));
    }

    public function indexAsync(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $moduleId = trim((string) $request->query('module_id', ''));
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $permissions = collect();
        $dbError = null;

        try {
            $query = Permission::with(['roles', 'module'])->orderBy('name');

            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('module', fn ($m) => $m->where('name', 'like', "%{$search}%"));
                });
            }

            if ($moduleId === 'unassigned') {
                $query->whereNull('module_id');
            } elseif ($moduleId !== '') {
                $query->where('module_id', (int) $moduleId);
            }

            $permissions = $query->paginate($perPage)->withQueryString();
        } catch (\Throwable $e) {
            $dbError = 'Gagal memuat data permission dari db_sdnprojectmanagement: '.$e->getMessage();
        }

        return view('master.permission.index_async', compact('permissions', 'dbError'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.permissions,name',
            'module_id' => 'nullable|integer|exists:db_sdnprojectmanagement.permission_module,id',
            'guard_name' => 'nullable|string|max:50',
        ]);

        $res = PermissionFacade::execute('store', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal menambah permission.');
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.permissions,name,'.$permission->id,
            'module_id' => 'nullable|integer|exists:db_sdnprojectmanagement.permission_module,id',
        ]);

        $validated['permission_id'] = $permission->id;
        $res = PermissionFacade::execute('update', $validated);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission')->with('success', $res['message'])
            : back()->withInput()->with('error', $res['message'] ?? 'Gagal memperbarui permission.');
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        $res = PermissionFacade::execute('destroy', ['permission_id' => $permission->id]);

        return ($res['success'] ?? false)
            ? redirect()->route('master.permission')->with('success', $res['message'])
            : back()->with('error', $res['message'] ?? 'Gagal menghapus permission.');
    }
}
