<?php

namespace App\Observers;

use App\Models\WorkspaceProjectGithubConfig;
use App\Traits\Auditable;
use Illuminate\Validation\ValidationException;

class WorkspaceProjectGithubConfigObserver
{
    use Auditable;

    public function creating(WorkspaceProjectGithubConfig $config): void
    {
        $config->repo_owner = trim((string) $config->repo_owner);
        $config->repo_name = trim((string) $config->repo_name);
        $config->default_branch = trim((string) ($config->default_branch ?: 'main'));

        $this->validateFields($config);
    }

    public function created(WorkspaceProjectGithubConfig $config): void
    {
        $this->recordModelAudit($config, 'CREATE', null, $this->sanitizeAudit($config->toArray()));
    }

    public function updating(WorkspaceProjectGithubConfig $config): void
    {
        $config->repo_owner = trim((string) $config->repo_owner);
        $config->repo_name = trim((string) $config->repo_name);
        $config->default_branch = trim((string) ($config->default_branch ?: 'main'));

        $this->validateFields($config);
    }

    public function updated(WorkspaceProjectGithubConfig $config): void
    {
        $this->recordModelAudit(
            $config,
            'UPDATE',
            $this->sanitizeAudit($config->getOriginal()),
            $this->sanitizeAudit($config->getChanges())
        );
    }

    public function deleting(WorkspaceProjectGithubConfig $config): void
    {
        $this->validateDeleteSoft($config);
    }

    public function deleted(WorkspaceProjectGithubConfig $config): void
    {
        $this->recordModelAudit($config, 'DELETE', $this->sanitizeAudit($config->toArray()), null);
    }

    public function restoring(WorkspaceProjectGithubConfig $config): void {}

    public function restored(WorkspaceProjectGithubConfig $config): void
    {
        $this->recordModelAudit($config, 'RESTORE', null, $this->sanitizeAudit($config->toArray()));
    }

    public function forceDeleting(WorkspaceProjectGithubConfig $config): void {}

    public function forceDeleted(WorkspaceProjectGithubConfig $config): void {}

    /**
     * Validasi sebelum menghapus konfigurasi GitHub proyek.
     */
    public function validateDeleteSoft(WorkspaceProjectGithubConfig $config): void
    {
        if (! $config->exists) {
            throw ValidationException::withMessages([
                'config' => 'Konfigurasi repository GitHub tidak ditemukan.',
            ]);
        }
    }

    protected function validateFields(WorkspaceProjectGithubConfig $config): void
    {
        if ($config->repo_owner === '' || $config->repo_name === '') {
            throw ValidationException::withMessages([
                'repository' => 'Owner dan nama repository GitHub wajib diisi.',
            ]);
        }
    }

    /**
     * Masking token agar tidak tercatat dalam plain text di log_models.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function sanitizeAudit(array $data): array
    {
        if (array_key_exists('access_token_encrypted', $data)) {
            $data['access_token_encrypted'] = $data['access_token_encrypted'] ? '***ENCRYPTED***' : null;
        }

        return $data;
    }
}
