<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceDocumentTemplate;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class DocumentTemplateService extends BaseBusinessService
{
    public const DOC_TYPES = [
        'brd' => 'BRD (Business Requirement)',
        'prd' => 'PRD (Product Requirement)',
        'fsd' => 'FSD (Functional Specification)',
        'erd' => 'ERD (Entity Relationship)',
        'blueprint' => 'Blueprints (Architecture)',
        'other' => 'Other / General',
    ];

    /**
     * Mengambil opsi filter doc_type untuk halaman Document Templates.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter template dimuat.', [
            'docTypes' => self::DOC_TYPES,
        ]);
    }

    /**
     * Mengambil daftar template dokumen (termasuk soft-deleted) dengan filter, pencarian, dan paginasi.
     */
    public function get_data(): array
    {
        if (! DocumentService::hasDocumentTemplateTable()) {
            return ResponseContract::bad_request(
                'Tabel workspace_documents_template belum tersedia di database. Jalankan DDL/Seed terlebih dahulu.'
            );
        }

        $search = trim((string) $this->getPayloadValue('search', ''));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $status = strtolower(trim((string) $this->getPayloadValue('status', '')));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = WorkspaceDocumentTemplate::with(['creator:id,name', 'updater:id,name'])
            ->when(DocumentCommentService::hasCommentsTable(), fn ($q) => $q->withCount('comments'))
            ->when($docType !== '' && $docType !== 'all', fn ($q) => $q->where('doc_type', $docType))
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('template_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('doc_type')
            ->orderBy('sort_order')
            ->orderByDesc('is_default')
            ->orderByDesc('id');

        return ResponseContract::success_ok('Daftar template dokumen dimuat.', [
            'templates' => $query->paginate($perPage)->withQueryString(),
        ]);
    }

    /**
     * Mengambil detail satu template dokumen untuk halaman editor penuh.
     */
    public function get_detail(): array
    {
        $template = WorkspaceDocumentTemplate::with(['creator:id,name', 'updater:id,name'])
            ->find((int) $this->getPayloadValue('template_id', 0));

        if (! $template) {
            return ResponseContract::not_found('Template dokumen tidak ditemukan.');
        }

        return ResponseContract::success_ok('Detail template dimuat.', [
            'template' => $template,
        ]);
    }

    /**
     * Menyimpan template dokumen baru ke workspace_documents_template.
     */
    public function store(): array
    {
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', 'brd')));
        $codeInput = strtoupper(trim((string) $this->getPayloadValue('template_code', '')));
        if ($codeInput === '') {
            $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $docType) ?: 'DOC', 0, 3));
            $next = WorkspaceDocumentTemplate::count() + 1;
            do {
                $codeInput = 'TPL-' . $prefix . '-' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
                $exists = WorkspaceDocumentTemplate::where('template_code', $codeInput)->exists();
                $next++;
            } while ($exists);
        }

        $isDefault = (bool) $this->getPayloadValue('is_default', false);
        if ($isDefault) {
            WorkspaceDocumentTemplate::where('doc_type', $docType)->update(['is_default' => false]);
        }

        $userId = $this->getPayloadValue('user_id') ?: auth()->id();
        $contentBody = DocumentService::sanitizeCmsHtml((string) $this->getPayloadValue('content_body', ''));
        if ($contentBody === '') {
            $contentBody = '<h1>' . e((string) $this->getPayloadValue('title')) . '</h1><p>Tulis kerangka template di sini...</p>';
        }

        $template = WorkspaceDocumentTemplate::create([
            'doc_type' => $docType,
            'template_code' => $codeInput,
            'title' => trim((string) $this->getPayloadValue('title')),
            'description' => trim((string) $this->getPayloadValue('description', '')),
            'content_body' => $contentBody,
            'is_default' => $isDefault,
            'is_active' => (bool) $this->getPayloadValue('is_active', true),
            'sort_order' => (int) $this->getPayloadValue('sort_order', 0),
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        return ResponseContract::created("Template '{$template->title}' ({$template->template_code}) berhasil dibuat.", $template);
    }

    /**
     * Memperbarui metadata dan/atau content_body template dokumen.
     */
    public function update(): array
    {
        $template = WorkspaceDocumentTemplate::find((int) $this->getPayloadValue('template_id', 0));
        if (! $template) {
            return ResponseContract::not_found('Template dokumen tidak ditemukan.');
        }

        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', $template->doc_type)));
        $isDefault = $this->getPayloadValue('is_default') !== null
            ? (bool) $this->getPayloadValue('is_default')
            : (bool) $template->is_default;

        if ($isDefault) {
            WorkspaceDocumentTemplate::where('doc_type', $docType)
                ->where('id', '!=', $template->id)
                ->update(['is_default' => false]);
        }

        $updateData = [
            'doc_type' => $docType,
            'template_code' => strtoupper(trim((string) $this->getPayloadValue('template_code', $template->template_code))),
            'title' => trim((string) $this->getPayloadValue('title', $template->title)),
            'description' => $this->getPayloadValue('description') !== null
                ? trim((string) $this->getPayloadValue('description'))
                : $template->description,
            'is_default' => $isDefault,
            'is_active' => $this->getPayloadValue('is_active') !== null
                ? (bool) $this->getPayloadValue('is_active')
                : (bool) $template->is_active,
            'sort_order' => $this->getPayloadValue('sort_order') !== null
                ? (int) $this->getPayloadValue('sort_order')
                : (int) $template->sort_order,
            'updated_by' => $this->getPayloadValue('user_id') ?: auth()->id(),
        ];

        $contentBodyInput = $this->getPayloadValue('content_body');
        if ($contentBodyInput !== null) {
            $updateData['content_body'] = DocumentService::sanitizeCmsHtml((string) $contentBodyInput);
        }

        $template->update($updateData);

        return ResponseContract::success_ok("Template '{$template->title}' berhasil diperbarui.", $template);
    }

    /**
     * Menduplikasi template dokumen yang sudah ada menjadi varian baru.
     */
    public function clone(): array
    {
        $source = WorkspaceDocumentTemplate::find((int) $this->getPayloadValue('template_id', 0));
        if (! $source) {
            return ResponseContract::not_found('Template sumber tidak ditemukan.');
        }

        $baseCode = $source->template_code . '-COPY';
        $newCode = $baseCode;
        $idx = 2;
        while (WorkspaceDocumentTemplate::where('template_code', $newCode)->exists()) {
            $newCode = $baseCode . '-' . $idx;
            $idx++;
        }

        $userId = $this->getPayloadValue('user_id') ?: auth()->id();
        $copy = WorkspaceDocumentTemplate::create([
            'doc_type' => $source->doc_type,
            'template_code' => $newCode,
            'title' => $source->title . ' (Copy)',
            'description' => $source->description,
            'content_body' => $source->content_body,
            'is_default' => false,
            'is_active' => true,
            'sort_order' => (int) $source->sort_order + 1,
            'created_by' => $userId,
            'updated_by' => $userId,
        ]);

        return ResponseContract::created("Template berhasil diduplikasi menjadi '{$copy->title}' ({$copy->template_code}).", $copy);
    }

    /**
     * Menghapus template dokumen (validasi default ada di Observer).
     */
    public function destroy(): array
    {
        $template = WorkspaceDocumentTemplate::find((int) $this->getPayloadValue('template_id', 0));
        if (! $template) {
            return ResponseContract::not_found('Template dokumen tidak ditemukan.');
        }

        $title = $template->title;
        $template->delete();

        return ResponseContract::success_ok("Template '{$title}' berhasil dihapus.");
    }
}
