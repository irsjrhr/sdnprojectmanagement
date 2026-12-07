<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\PermissionModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\PermissionRegistrar;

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

        try {
            $permission = Permission::create([
                'name' => trim($validated['name']),
                'module_id' => $validated['module_id'] ?? null,
                'guard_name' => $validated['guard_name'] ?? 'web',
            ]);

            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return redirect()->route('master.permission')->with('success', "Permission '{$permission->name}' berhasil ditambahkan.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal menambah permission: '.$e->getMessage());
        }
    }

    public function update(Request $request, Permission $permission): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:db_sdnprojectmanagement.permissions,name,'.$permission->id,
            'module_id' => 'nullable|integer|exists:db_sdnprojectmanagement.permission_module,id',
        ]);

        try {
            $permission->update([
                'name' => trim($validated['name']),
                'module_id' => $validated['module_id'] ?? null,
            ]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return redirect()->route('master.permission')->with('success', "Permission '{$permission->name}' berhasil diperbarui.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui permission: '.$e->getMessage());
        }
    }

    public function destroy(Permission $permission): RedirectResponse
    {
        try {
            $name = $permission->name;
            $permission->delete();
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return redirect()->route('master.permission')->with('success', "Permission '{$name}' berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus permission: '.$e->getMessage());
        }
    }
}
