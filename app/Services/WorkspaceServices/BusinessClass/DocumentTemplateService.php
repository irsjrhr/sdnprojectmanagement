<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceCmsTemplate;
use App\Models\WorkspaceDocumentTemplate;
use App\Models\WorkspaceDocumentType;
use App\Models\WorkspaceDocumentTypeHasTemplate;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Facades\DB;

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
        if (DocumentService::hasMasterDocTypeTable()) {
            $types = WorkspaceDocumentType::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->pluck('name', 'slug')
                ->toArray();

            if (! empty($types)) {
                return ResponseContract::success_ok('Filter template dimuat.', [
                    'docTypes' => $types,
                ]);
            }
        }

        return ResponseContract::success_ok('Filter template dimuat.', [
            'docTypes' => self::DOC_TYPES,
        ]);
    }

    /**
     * Mengambil daftar template dokumen (termasuk soft-deleted) dengan filter, pencarian, dan paginasi.
     */
    public function get_data(): array
    {
        $search = trim((string) $this->getPayloadValue('search', ''));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $status = strtolower(trim((string) $this->getPayloadValue('status', '')));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        if (DocumentService::hasCmsTemplateTables()) {
            $query = WorkspaceCmsTemplate::with([
                'creator:id,name',
                'updater:id,name',
                'documentTypes' => fn ($q) => $q->select('workspace_document_type.id', 'slug', 'name', 'short_code', 'badge_class'),
            ])
                ->when(DocumentCommentService::hasCommentsTable(), fn ($q) => $q->withCount('comments'))
                ->when($docType !== '' && $docType !== 'all', fn ($q) => $q->whereHas('documentTypes', fn ($dt) => $dt->where('slug', $docType)))
                ->when($status === 'active', fn ($q) => $q->where('is_active', true))
                ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
                ->when($search !== '', function ($q) use ($search) {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('template_code', 'like', "%{$search}%")
                            ->orWhere('title', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%");
                    });
                })
                ->orderBy('sort_order')
                ->orderByDesc('id');

            $paginator = $query->paginate($perPage)->withQueryString();
            $paginator->getCollection()->transform(fn (WorkspaceCmsTemplate $tpl) => $this->hydrateVirtualFields($tpl, $docType));

            return ResponseContract::success_ok('Daftar template dokumen dimuat.', [
                'templates' => $paginator,
            ]);
        }

        if (! DocumentService::hasDocumentTemplateTable()) {
            return ResponseContract::bad_request(
                'Tabel workspace_cms_templates / workspace_documents_template belum tersedia di database. Jalankan DDL terlebih dahulu.'
            );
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
        $id = (int) $this->getPayloadValue('template_id', 0);

        if (DocumentService::hasCmsTemplateTables()) {
            $template = WorkspaceCmsTemplate::with([
                'creator:id,name',
                'updater:id,name',
                'documentTypes:id,slug,name,short_code',
            ])->find($id);

            if (! $template) {
                return ResponseContract::not_found('Template dokumen tidak ditemukan.');
            }

            return ResponseContract::success_ok('Detail template dimuat.', [
                'template' => $this->hydrateVirtualFields($template),
            ]);
        }

        $template = WorkspaceDocumentTemplate::with(['creator:id,name', 'updater:id,name'])->find($id);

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
        $docTypes = $this->resolveDocTypesPayload();
        $primaryDocType = $docTypes[0] ?? 'brd';

        if (DocumentService::hasCmsTemplateTables()) {
            $codeInput = strtoupper(trim((string) $this->getPayloadValue('template_code', '')));
            if ($codeInput === '') {
                $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $primaryDocType) ?: 'DOC', 0, 3));
                $next = WorkspaceCmsTemplate::count() + 1;
                do {
                    $codeInput = 'TPL-' . $prefix . '-' . str_pad((string) $next, 2, '0', STR_PAD_LEFT);
                    $exists = WorkspaceCmsTemplate::where('template_code', $codeInput)->exists();
                    $next++;
                } while ($exists);
            }

            $isDefault = (bool) $this->getPayloadValue('is_default', false);
            $sortOrder = (int) $this->getPayloadValue('sort_order', 0);
            $userId = $this->getPayloadValue('user_id') ?: auth()->id();
            $contentBody = DocumentService::sanitizeCmsHtml((string) $this->getPayloadValue('content_body', ''));
            if ($contentBody === '') {
                $contentBody = '<h1>' . e((string) $this->getPayloadValue('title')) . '</h1><p>Tulis kerangka template di sini...</p>';
            }

            $template = DB::connection('db_sdnprojectmanagement')->transaction(function () use (
                $codeInput, $contentBody, $docTypes, $isDefault, $sortOrder, $userId
            ) {
                $tpl = WorkspaceCmsTemplate::create([
                    'template_code' => $codeInput,
                    'title' => trim((string) $this->getPayloadValue('title')),
                    'description' => trim((string) $this->getPayloadValue('description', '')),
                    'content_body' => $contentBody,
                    'is_active' => (bool) $this->getPayloadValue('is_active', true),
                    'sort_order' => $sortOrder,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                $this->syncTemplateDocumentTypes($tpl, $docTypes, $isDefault, $sortOrder);

                return $tpl->load('documentTypes:id,slug,name,short_code');
            });

            return ResponseContract::created(
                "Template '{$template->title}' ({$template->template_code}) berhasil dibuat.",
                $this->hydrateVirtualFields($template, $primaryDocType)
            );
        }

        $docType = $primaryDocType;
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
        $templateId = (int) $this->getPayloadValue('template_id', 0);

        if (DocumentService::hasCmsTemplateTables()) {
            $template = WorkspaceCmsTemplate::with('documentTypes:id,slug')->find($templateId);
            if (! $template) {
                return ResponseContract::not_found('Template dokumen tidak ditemukan.');
            }

            $existingSlugs = $template->documentTypes->pluck('slug')->all();
            $docTypes = $this->resolveDocTypesPayload($existingSlugs ?: ['brd']);
            $primaryDocType = $docTypes[0] ?? 'brd';

            $currentDefault = $template->documentTypeLinks()->where('is_default', true)->exists();
            $isDefault = $this->getPayloadValue('is_default') !== null
                ? (bool) $this->getPayloadValue('is_default')
                : $currentDefault;

            $sortOrder = $this->getPayloadValue('sort_order') !== null
                ? (int) $this->getPayloadValue('sort_order')
                : (int) $template->sort_order;

            $updateData = [
                'template_code' => strtoupper(trim((string) $this->getPayloadValue('template_code', $template->template_code))),
                'title' => trim((string) $this->getPayloadValue('title', $template->title)),
                'description' => $this->getPayloadValue('description') !== null
                    ? trim((string) $this->getPayloadValue('description'))
                    : $template->description,
                'is_active' => $this->getPayloadValue('is_active') !== null
                    ? (bool) $this->getPayloadValue('is_active')
                    : (bool) $template->is_active,
                'sort_order' => $sortOrder,
                'updated_by' => $this->getPayloadValue('user_id') ?: auth()->id(),
            ];

            $contentBodyInput = $this->getPayloadValue('content_body');
            if ($contentBodyInput !== null) {
                $updateData['content_body'] = DocumentService::sanitizeCmsHtml((string) $contentBodyInput);
            }

            DB::connection('db_sdnprojectmanagement')->transaction(function () use (
                $template, $updateData, $docTypes, $isDefault, $sortOrder
            ) {
                $template->update($updateData);
                $this->syncTemplateDocumentTypes($template, $docTypes, $isDefault, $sortOrder);
            });

            $template->load('documentTypes:id,slug,name,short_code');

            return ResponseContract::success_ok(
                "Template '{$template->title}' berhasil diperbarui.",
                $this->hydrateVirtualFields($template, $primaryDocType)
            );
        }

        $template = WorkspaceDocumentTemplate::find($templateId);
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
        $templateId = (int) $this->getPayloadValue('template_id', 0);

        if (DocumentService::hasCmsTemplateTables()) {
            $source = WorkspaceCmsTemplate::with('documentTypes:id,slug')->find($templateId);
            if (! $source) {
                return ResponseContract::not_found('Template sumber tidak ditemukan.');
            }

            $baseCode = $source->template_code . '-COPY';
            $newCode = $baseCode;
            $idx = 2;
            while (WorkspaceCmsTemplate::where('template_code', $newCode)->exists()) {
                $newCode = $baseCode . '-' . $idx;
                $idx++;
            }

            $userId = $this->getPayloadValue('user_id') ?: auth()->id();
            $docTypes = $source->documentTypes->pluck('slug')->all();

            $copy = DB::connection('db_sdnprojectmanagement')->transaction(function () use ($source, $newCode, $userId, $docTypes) {
                $tpl = WorkspaceCmsTemplate::create([
                    'template_code' => $newCode,
                    'title' => $source->title . ' (Copy)',
                    'description' => $source->description,
                    'content_body' => $source->content_body,
                    'is_active' => true,
                    'sort_order' => (int) $source->sort_order + 1,
                    'created_by' => $userId,
                    'updated_by' => $userId,
                ]);

                $this->syncTemplateDocumentTypes($tpl, $docTypes, false, (int) $tpl->sort_order);

                return $tpl->load('documentTypes:id,slug,name,short_code');
            });

            return ResponseContract::created(
                "Template berhasil diduplikasi menjadi '{$copy->title}' ({$copy->template_code}).",
                $this->hydrateVirtualFields($copy)
            );
        }

        $source = WorkspaceDocumentTemplate::find($templateId);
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
        $templateId = (int) $this->getPayloadValue('template_id', 0);

        if (DocumentService::hasCmsTemplateTables()) {
            $template = WorkspaceCmsTemplate::find($templateId);
            if (! $template) {
                return ResponseContract::not_found('Template dokumen tidak ditemukan.');
            }

            $title = $template->title;
            $template->delete();

            return ResponseContract::success_ok("Template '{$title}' berhasil dihapus.");
        }

        $template = WorkspaceDocumentTemplate::find($templateId);
        if (! $template) {
            return ResponseContract::not_found('Template dokumen tidak ditemukan.');
        }

        $title = $template->title;
        $template->delete();

        return ResponseContract::success_ok("Template '{$title}' berhasil dihapus.");
    }

    /**
     * Mengambil array slug doc_type dari payload (mendukung doc_types[] maupun doc_type tunggal).
     *
     * @param  array<int, string>  $fallback
     * @return array<int, string>
     */
    protected function resolveDocTypesPayload(array $fallback = ['brd']): array
    {
        $rawList = $this->getPayloadValue('doc_types');
        $slugs = [];

        if (is_array($rawList)) {
            foreach ($rawList as $item) {
                $s = strtolower(trim((string) $item));
                if ($s !== '') {
                    $slugs[] = $s;
                }
            }
        }

        $single = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        if ($single !== '' && ! in_array($single, $slugs, true)) {
            array_unshift($slugs, $single);
        }

        $slugs = array_values(array_unique($slugs));

        return ! empty($slugs) ? $slugs : $fallback;
    }

    /**
     * Menyinkronkan relasi pivot workspace_documenttype_has_template untuk sebuah CMS template.
     *
     * @param  array<int, string>  $docTypeSlugs
     */
    protected function syncTemplateDocumentTypes(
        WorkspaceCmsTemplate $template,
        array $docTypeSlugs,
        bool $isDefault,
        int $sortOrder
    ): void {
        $typeIds = WorkspaceDocumentType::whereIn('slug', $docTypeSlugs)->pluck('id')->all();
        if (empty($typeIds)) {
            return;
        }

        if ($isDefault) {
            WorkspaceDocumentTypeHasTemplate::whereIn('document_type_id', $typeIds)
                ->where('cms_template_id', '!=', $template->id)
                ->update(['is_default' => false]);
        }

        WorkspaceDocumentTypeHasTemplate::where('cms_template_id', $template->id)
            ->whereNotIn('document_type_id', $typeIds)
            ->delete();

        foreach ($typeIds as $typeId) {
            WorkspaceDocumentTypeHasTemplate::updateOrCreate(
                [
                    'document_type_id' => (int) $typeId,
                    'cms_template_id' => (int) $template->id,
                ],
                [
                    'is_default' => $isDefault,
                    'sort_order' => $sortOrder,
                ]
            );
        }
    }

    /**
     * Menambahkan properti virtual (doc_type, doc_types, is_default) agar kompatibel dengan view & UI eksisting.
     */
    protected function hydrateVirtualFields(WorkspaceCmsTemplate $template, string $filterDocType = ''): WorkspaceCmsTemplate
    {
        $types = $template->relationLoaded('documentTypes') ? $template->documentTypes : collect();
        $primary = $filterDocType !== ''
            ? ($types->firstWhere('slug', $filterDocType) ?? $types->first())
            : $types->first();

        $template->setAttribute('doc_type', $primary?->slug ?? ($filterDocType !== '' ? $filterDocType : 'other'));
        $template->setAttribute('doc_types', $types->pluck('slug')->values()->all());
        $template->setAttribute(
            'is_default',
            $primary ? (bool) $primary->pivot->is_default : $types->contains(fn ($t) => (bool) $t->pivot->is_default)
        );

        return $template;
    }
}
