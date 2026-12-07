<?php

declare(strict_types=1);

namespace App\Services\MasterServices\BusinessClass;

use App\Models\Role;
use App\Models\User;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Traits\Auditable;
use Illuminate\Support\Facades\Hash;

class UserService extends BaseBusinessService
{
    /**
     * Mengambil daftar role untuk filter dan modal pada halaman Users.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter users dimuat.', [
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    /**
     * Mengambil daftar user terpaginasi dengan filter pencarian dan role.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $roleFilter = trim((string) $this->getPayloadValue('role', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 10;

        $query = User::with('roles')->orderBy('name');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($roleFilter === 'no_role') {
            $query->doesntHave('roles');
        } elseif ($roleFilter !== '') {
            $query->whereHas('roles', fn ($q) => $q->where('name', $roleFilter));
        }

        return ResponseContract::success_ok('Data users dimuat.', [
            'users' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    /**
     * @DTO Payload Requirements:
     * - name (string)
     * - username (?string)
     * - email (string)
     * - password (string)
     * - role (?string)
     */
    public function store(): array
    {
        $name = trim((string) $this->getPayloadValue('name'));
        $username = $this->getPayloadValue('username');
        $email = strtolower(trim((string) $this->getPayloadValue('email')));
        $password = (string) $this->getPayloadValue('password');
        $role = $this->getPayloadValue('role');

        $user = User::create([
            'name' => $name,
            'username' => ! empty($username) ? strtolower(trim((string) $username)) : null,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        // Penjagaan 1 User = 1 Role
        $roleList = ! empty($role) ? [$role] : [];
        $user->syncRoles($roleList);

        if (! empty($roleList)) {
            Auditable::recordModelAudit($user, 'SYNC_ROLES', ['roles' => []], ['roles' => $roleList]);
        }

        return ResponseContract::created("User '{$user->name}' berhasil ditambahkan.", $user);
    }

    /**
     * @DTO Payload Requirements:
     * - user_id (int)
     * - name (string)
     * - username (?string)
     * - email (string)
     * - password (?string)
     * - role (?string)
     */
    public function update(): array
    {
        $userId = (int) $this->getPayloadValue('user_id');
        $user = User::find($userId);

        if (! $user) {
            return ResponseContract::not_found('User tidak ditemukan.');
        }

        $username = $this->getPayloadValue('username');
        $payload = [
            'name' => trim((string) $this->getPayloadValue('name')),
            'username' => ! empty($username) ? strtolower(trim((string) $username)) : null,
            'email' => strtolower(trim((string) $this->getPayloadValue('email'))),
        ];

        $password = $this->getPayloadValue('password');
        if (! empty($password)) {
            $payload['password'] = Hash::make((string) $password);
        }

        $user->update($payload);

        // Penjagaan 1 User = 1 Role
        $oldRoles = $user->roles()->pluck('name')->values()->toArray();
        $role = $this->getPayloadValue('role');
        $newRoles = ! empty($role) ? [$role] : [];
        $user->syncRoles($newRoles);

        if ($oldRoles !== $newRoles) {
            Auditable::recordModelAudit($user, 'SYNC_ROLES', ['roles' => $oldRoles], ['roles' => $newRoles]);
        }

        return ResponseContract::success_ok("User '{$user->name}' berhasil diperbarui.", $user);
    }

    /**
     * @DTO Payload Requirements:
     * - user_id (int)
     * - actor_id (?int)
     */
    public function destroy(): array
    {
        $userId = (int) $this->getPayloadValue('user_id');
        $actorId = $this->getPayloadValue('actor_id');

        if ($actorId !== null && (int) $actorId === $userId) {
            return ResponseContract::bad_request('Anda tidak dapat menghapus akun Anda sendiri yang sedang login.');
        }

        $user = User::find($userId);
        if (! $user) {
            return ResponseContract::not_found('User tidak ditemukan.');
        }

        $name = $user->name;
        $user->delete();

        return ResponseContract::success_ok("User '{$name}' berhasil dihapus.");
    }
}
