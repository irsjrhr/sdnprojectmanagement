<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PermissionModule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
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

        try {
            $name = trim($validated['name']);
            $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($name);

            $module = PermissionModule::create([
                'name' => $name,
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
            ]);

            return redirect()->route('master.permission-module')->with('success', "Module '{$module->name}' berhasil ditambahkan.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal menambah permission module: '.$e->getMessage());
        }
    }

    public function update(Request $request, PermissionModule $permissionModule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:db_sdnprojectmanagement.permission_module,name,'.$permissionModule->id,
            'slug' => 'nullable|string|max:100|unique:db_sdnprojectmanagement.permission_module,slug,'.$permissionModule->id,
            'description' => 'nullable|string|max:255',
        ]);

        try {
            $name = trim($validated['name']);
            $slug = ! empty($validated['slug']) ? Str::slug($validated['slug']) : Str::slug($name);

            $permissionModule->update([
                'name' => $name,
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
            ]);

            return redirect()->route('master.permission-module')->with('success', "Module '{$permissionModule->name}' berhasil diperbarui.");
        } catch (\Throwable $e) {
            return back()->withInput()->with('error', 'Gagal memperbarui permission module: '.$e->getMessage());
        }
    }

    public function destroy(PermissionModule $permissionModule): RedirectResponse
    {
        try {
            if ($permissionModule->permissions()->count() > 0) {
                return back()->with('error', "Module '{$permissionModule->name}' masih digunakan oleh permission aktif.");
            }

            $name = $permissionModule->name;
            $permissionModule->delete();

            return redirect()->route('master.permission-module')->with('success', "Module '{$name}' berhasil dihapus.");
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal menghapus permission module: '.$e->getMessage());
        }
    }
}
