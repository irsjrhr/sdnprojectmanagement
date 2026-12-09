<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MasterServices\FaceCade\UserFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UsersController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman utama Master Users beserta daftar role untuk filter dan form.
     * @route GET /master/users (master.users)
     */
    public function index(): View
    {
        $res = UserFacade::execute('get_filters', recordLog: false);
        $roles = $res['data']['roles'] ?? collect();

        return view('master.users.index', compact('roles'));
    }

    /**
     * Memuat partial HTML tabel daftar user secara asynchronous dengan filter pencarian, role, dan paginasi.
     * @route GET /master/users/async (master.users.async)
     */
    public function indexAsync(Request $request): View
    {
        $res = UserFacade::execute('get_data', $request->only(['search', 'role', 'per_page']), recordLog: false);

        return view('master.users.index_async', [
            'users' => $res['data']['users'] ?? collect(),
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat data user.'),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi input dan menyimpan akun user baru beserta penugasan role-nya melalui UserFacade.
     * @route POST /master/api-data/users (master.users.store)
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:255|unique:db_sdnprojectmanagement.users,username',
            'email' => 'required|email|max:255|unique:db_sdnprojectmanagement.users,email',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string|exists:db_sdnprojectmanagement.roles,name',
        ]);

        $res = UserFacade::execute('store', $validated);

        return $this->crudResponse($request, $res, 'master.users', 'Gagal menambah user.');
    }

    /**
     * Memvalidasi input dan memperbarui profil serta role akun user yang dipilih melalui UserFacade.
     * @route PUT /master/api-data/users/{user} (master.users.update)
     */
    public function update(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'nullable|string|max:255|unique:db_sdnprojectmanagement.users,username,'.$user->id,
            'email' => 'required|email|max:255|unique:db_sdnprojectmanagement.users,email,'.$user->id,
            'password' => 'nullable|string|min:8',
            'role' => 'nullable|string|exists:db_sdnprojectmanagement.roles,name',
        ]);

        $validated['user_id'] = $user->id;
        $res = UserFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'master.users', 'Gagal memperbarui user.');
    }

    /**
     * Menghapus akun user yang dipilih melalui UserFacade dengan menyertakan ID aktor penghapus.
     * @route DELETE /master/api-data/users/{user} (master.users.destroy)
     */
    public function destroy(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $res = UserFacade::execute('destroy', [
            'user_id' => $user->id,
            'actor_id' => auth()->id(),
        ]);

        return $this->crudResponse($request, $res, 'master.users', 'Gagal menghapus user.');
    }
}
