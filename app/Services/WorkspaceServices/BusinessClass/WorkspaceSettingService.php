<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceSetting;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class WorkspaceSettingService extends BaseBusinessService
{
    /**
     * Mengambil seluruh konfigurasi workspace yang dikelompokkan per setting_group.
     */
    public function get_data(): array
    {
        $rows = WorkspaceSetting::orderBy('setting_group')->orderBy('setting_key')->get();
        $grouped = [];

        foreach ($rows as $row) {
            $grouped[$row->setting_group][$row->setting_key] = $row->setting_value;
        }

        return ResponseContract::success_ok('Pengaturan workspace dimuat.', [
            'settings' => $grouped,
            'rows' => $rows,
        ]);
    }

    /**
     * Menyimpan atau memperbarui pasangan key-value pengaturan pada grup tertentu.
     */
    public function update(): array
    {
        $group = trim((string) $this->getPayloadValue('setting_group', 'general'));
        $items = $this->getPayloadValue('settings', []);
        $updatedBy = $this->getPayloadValue('updated_by') ?: auth()->id();

        if (! is_array($items) || empty($items)) {
            return ResponseContract::bad_request('Tidak ada parameter pengaturan yang dikirim.');
        }

        foreach ($items as $key => $value) {
            WorkspaceSetting::updateOrCreate(
                [
                    'setting_group' => $group,
                    'setting_key' => (string) $key,
                ],
                [
                    'setting_value' => is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? ''),
                    'updated_by' => $updatedBy,
                ]
            );
        }

        return ResponseContract::success_ok("Pengaturan grup '{$group}' berhasil disimpan.");
    }
}
