<?php

declare(strict_types=1);

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class WorkspaceSlaPolicyObserver extends BaseAuditObserver
{
    /**
     * Validasi sebelum penghapusan kebijakan SLA proyek (Soft Delete).
     *
     * @throws ValidationException
     */
    public function validateDeleteSoft(Model $model): void
    {
        // Kebijakan SLA proyek bersifat override opsional; saat dihapus, evaluasi otomatis kembali ke Master SLA Tier.
    }
}
