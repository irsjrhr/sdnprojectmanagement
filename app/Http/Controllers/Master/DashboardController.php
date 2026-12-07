<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $roles = collect();

        try {
            $roles = Role::orderBy('name')->get();
        } catch (\Throwable $e) {
            // Ditangani oleh async endpoint
        }

        return view('master.dashboard.index', compact('roles'));
    }

    public function indexAsync(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $roleFilter = trim((string) $request->query('role', ''));

        $totalUsers = 0;
        $totalRoles = 0;
        $totalPermissions = 0;
        $recentUsers = collect();
        $roles = collect();
        $dbError = null;

        try {
            $totalUsers = User::count();
            $totalRoles = Role::count();
            $totalPermissions = Permission::count();

            $usersQuery = User::with('roles')->latest('id');

            if ($search !== '') {
                $usersQuery->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            }

            if ($roleFilter !== '') {
                $usersQuery->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
            }

            $recentUsers = $usersQuery->take(8)->get();
            $roles = Role::withCount('users')->orderBy('name')->get();
        } catch (\Throwable $e) {
            $dbError = 'Koneksi ke database db_sdnprojectmanagement belum tersedia: '.$e->getMessage();
        }

        return view('master.dashboard.index_async', compact(
            'totalUsers',
            'totalRoles',
            'totalPermissions',
            'recentUsers',
            'roles',
            'dbError'
        ));
    }
}
