<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceCmsTemplate;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentTemplate;
use App\Models\WorkspaceDocumentType;
use App\Models\WorkspaceDocumentVersion;
use App\Models\WorkspaceProject;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DocumentService extends BaseBusinessService
{
    protected static ?bool $hasFileColumns = null;

    protected static ?bool $hasCmsColumns = null;

    protected static ?bool $hasTemplateTable = null;

    protected static ?bool $hasMasterDocTypeTable = null;

    protected static ?bool $hasCmsTemplateTables = null;

    protected static ?bool $isDocTypeNumericFk = null;

    /**
     * Memeriksa apakah kolom file langsung (filename, file_path, size_bytes, size_label) tersedia pada workspace_documents.
     */
    public static function hasDocumentFileColumns(): bool
    {
        if (self::$hasFileColumns === null) {
            self::$hasFileColumns = Schema::connection('db_sdnprojectmanagement')
                ->hasColumns('workspace_documents', ['filename', 'file_path', 'size_bytes', 'size_label']);
        }

        return self::$hasFileColumns;
    }

    /**
     * Memeriksa apakah kolom CMS (content_mode, content_body) tersedia pada workspace_documents.
     */
    public static function hasDocumentCmsColumns(): bool
    {
        if (self::$hasCmsColumns === null) {
            self::$hasCmsColumns = Schema::connection('db_sdnprojectmanagement')
                ->hasColumns('workspace_documents', ['content_mode', 'content_body']);
        }

        return self::$hasCmsColumns;
    }

    /**
     * Memeriksa apakah tabel workspace_documents_template sudah tersedia di database.
     */
    public static function hasDocumentTemplateTable(): bool
    {
        if (self::$hasTemplateTable === null) {
            self::$hasTemplateTable = Schema::connection('db_sdnprojectmanagement')
                ->hasTable('workspace_documents_template');
        }

        return self::$hasTemplateTable;
    }

    /**
     * Memeriksa apakah tabel master workspace_document_type sudah tersedia di database.
     */
    public static function hasMasterDocTypeTable(): bool
    {
        if (self::$hasMasterDocTypeTable === null) {
            self::$hasMasterDocTypeTable = Schema::connection('db_sdnprojectmanagement')
                ->hasTable('workspace_document_type');
        }

        return self::$hasMasterDocTypeTable;
    }

    /**
     * Memeriksa apakah tabel baru workspace_cms_templates & pivot workspace_documenttype_has_template tersedia.
     */
    public static function hasCmsTemplateTables(): bool
    {
        if (self::$hasCmsTemplateTables === null) {
            $schema = Schema::connection('db_sdnprojectmanagement');
            self::$hasCmsTemplateTables = self::hasMasterDocTypeTable()
                && $schema->hasTable('workspace_cms_templates')
                && $schema->hasTable('workspace_documenttype_has_template');
        }

        return self::$hasCmsTemplateTables;
    }

    /**
     * Memeriksa apakah kolom workspace_documents.doc_type sudah dikonversi menjadi BIGINT FK ke workspace_document_type.
     */
    public static function isDocumentDocTypeNumericFk(): bool
    {
        if (self::$isDocTypeNumericFk === null) {
            if (! self::hasMasterDocTypeTable()) {
                self::$isDocTypeNumericFk = false;
            } else {
                $colType = Schema::connection('db_sdnprojectmanagement')
                    ->getColumnType('workspace_documents', 'doc_type');
                self::$isDocTypeNumericFk = in_array(
                    strtolower((string) $colType),
                    ['bigint', 'integer', 'int', 'smallint', 'tinyint'],
                    true
                );
            }
        }

        return self::$isDocTypeNumericFk;
    }

    /**
     * Menerapkan filter doc_type berdasarkan slug (mendukung kolom FK numerik maupun string lama).
     */
    public static function applyDocTypeSlugFilter($query, string $slug): void
    {
        $slug = strtolower(trim($slug));
        if ($slug === '' || $slug === 'all') {
            return;
        }

        if (self::isDocumentDocTypeNumericFk()) {
            $typeId = WorkspaceDocumentType::where('slug', $slug)->value('id');
            $query->where('doc_type', $typeId ? (int) $typeId : -1);

            return;
        }

        $query->whereRaw('LOWER(doc_type) = ?', [$slug]);
    }

    /**
     * Mengambil daftar template dokumen CMS aktif (prioritas tabel baru workspace_cms_templates + relasi doc_type).
     */
    public function get_templates(): array
    {
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));

        if (self::hasCmsTemplateTables()) {
            $templates = WorkspaceCmsTemplate::with([
                'documentTypes' => fn ($q) => $q->select('workspace_document_type.id', 'slug', 'name', 'short_code'),
            ])
                ->where('is_active', true)
                ->when($docType !== '', fn ($q) => $q->whereHas('documentTypes', fn ($dt) => $dt->where('slug', $docType)))
                ->get()
                ->map(function (WorkspaceCmsTemplate $tpl) use ($docType) {
                    $matchedType = $docType !== ''
                        ? $tpl->documentTypes->firstWhere('slug', $docType)
                        : $tpl->documentTypes->first();

                    return (object) [
                        'id' => (int) $tpl->id,
                        'doc_type' => $matchedType?->slug ?? ($docType !== '' ? $docType : 'other'),
                        'doc_types' => $tpl->documentTypes->pluck('slug')->values()->all(),
                        'template_code' => $tpl->template_code,
                        'title' => $tpl->title,
                        'description' => $tpl->description,
                        'content_body' => $tpl->content_body,
                        'is_default' => $matchedType ? (bool) $matchedType->pivot->is_default : false,
                        'sort_order' => $matchedType ? (int) $matchedType->pivot->sort_order : (int) $tpl->sort_order,
                    ];
                })
                ->sortBy([
                    ['sort_order', 'asc'],
                    ['is_default', 'desc'],
                    ['id', 'asc'],
                ])
                ->values();

            return ResponseContract::success_ok('Template dokumen dimuat.', [
                'templates' => $templates,
            ]);
        }

        if (! self::hasDocumentTemplateTable()) {
            return ResponseContract::success_ok('Tabel template belum tersedia; menggunakan fallback bawaan.', [
                'templates' => collect(),
            ]);
        }

        $templates = WorkspaceDocumentTemplate::where('is_active', true)
            ->when($docType !== '', fn ($q) => $q->where('doc_type', $docType))
            ->orderBy('sort_order')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get(['id', 'doc_type', 'template_code', 'title', 'description', 'content_body', 'is_default', 'sort_order']);

        return ResponseContract::success_ok('Template dokumen dimuat.', [
            'templates' => $templates,
        ]);
    }

    /**
     * Membersihkan tag script dan atribut event berbahaya pada konten HTML CMS.
     */
    public static function sanitizeCmsHtml(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        $clean = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $raw) ?? $raw;
        $clean = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return trim($clean);
    }
    /**
     * Mengembalikan daftar project_id yang dapat dilihat modul dokumentasinya oleh user (berdasarkan role proyek).
     *
     * @return array<int, int>|null
     */
    protected static function getViewableProjectIds(): ?array
    {
        $user = auth()->user();
        $projAuth = app(ProjectAuthorizationService::class);
        $accessibleIds = $projAuth->getAccessibleProjectIds($user);
        if ($accessibleIds === null) {
            return null;
        }

        return $projAuth->filterProjectIdsByPermission($user, $accessibleIds, 'documentation.view');
    }

    /**
     * Mengambil daftar proyek untuk dropdown filter & form unggah dokumen.
     */
    public function get_filters(): array
    {
        $accessibleIds = self::getViewableProjectIds();

        return ResponseContract::success_ok('Filter dokumen dimuat.', [
            'projects' => WorkspaceProject::when($accessibleIds !== null, fn ($q) => $q->whereIn('id', $accessibleIds ?: [0]))
                ->orderBy('title')
                ->get(['id', 'code', 'title']),
        ]);
    }
    /**
     * Mengambil daftar dokumen proyek dari workspace_documents beserta jumlah revisinya.
     */
    public function get_data(): array
    {
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $search = trim((string) $this->getPayloadValue('search', ''));
        $accessibleIds = self::getViewableProjectIds();

        $allProjectDocs = WorkspaceDocument::with(['project:id,code,title', 'author:id,name,email', 'documentType:id,slug,name,short_code,badge_class'])
            ->when($accessibleIds !== null, fn ($q) => $q->where(function ($sub) use ($accessibleIds) {
                $sub->whereIn('project_id', $accessibleIds ?: [0])->orWhereNull('project_id');
            }))
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->orderByDesc('id')
            ->get();

        $docIds = $allProjectDocs->pluck('id')->filter()->values();
        $versionCounts = $docIds->isNotEmpty()
            ? WorkspaceDocumentVersion::whereIn('document_id', $docIds)
                ->selectRaw('document_id, COUNT(*) as total')
                ->groupBy('document_id')
                ->pluck('total', 'document_id')
            : collect();

        $allProjectDocs->each(function (WorkspaceDocument $doc) use ($versionCounts) {
            $doc->setAttribute('versions_count', (int) ($versionCounts->get($doc->id) ?? 1));
        });

        if (DocumentCommentService::hasCommentsTable() && $allProjectDocs->isNotEmpty()) {
            $commentCounts = \App\Models\WorkspaceDocumentComment::where('target_type', \App\Models\WorkspaceDocumentComment::TARGET_DOCUMENT)
                ->whereIn('target_id', $allProjectDocs->pluck('id')->all())
                ->selectRaw('target_id, COUNT(*) as total')
                ->groupBy('target_id')
                ->pluck('total', 'target_id');

            $allProjectDocs->each(function (WorkspaceDocument $doc) use ($commentCounts) {
                $doc->setAttribute('comments_count', (int) ($commentCounts->get($doc->id) ?? 0));
            });
        }

        $filteredDocs = $allProjectDocs->filter(function (WorkspaceDocument $doc) use ($docType, $search) {
            if ($docType !== '' && $docType !== 'all' && $doc->resolveDocTypeSlug() !== $docType) {
                return false;
            }
            if ($search !== '') {
                $content = is_array($doc->content_json) ? $doc->content_json : [];
                $haystack = mb_strtolower(implode(' ', [
                    $doc->doc_code ?? '',
                    $doc->title ?? '',
                    $doc->filename ?? ($content['filename'] ?? ''),
                    $doc->author->name ?? '',
                    $doc->project->title ?? '',
                ]));
                if (! str_contains($haystack, mb_strtolower($search))) {
                    return false;
                }
            }

            return true;
        })->values();

        $grouped = [
            'brd' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'brd')->values(),
            'fsd' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'fsd')->values(),
            'prd' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'prd')->values(),
            'erd' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'erd')->values(),
            'blueprint' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'blueprint')->values(),
            'assets' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'assets')->values(),
            'other' => $allProjectDocs->filter(fn ($d) => $d->resolveDocTypeSlug() === 'other')->values(),
        ];

        return ResponseContract::success_ok('Data dokumen dimuat.', [
            'documents' => $filteredDocs,
            'grouped' => $grouped,
            'totalCount' => $allProjectDocs->count(),
        ]);
    }

    /**
     * Mengambil daftar dokumen per kategori dengan pencarian dan paginasi untuk setiap box kategori.
     */
    public function get_category_data(): array
    {
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', 'brd')));
        $search = trim((string) $this->getPayloadValue('search', ''));
        $sort = trim((string) $this->getPayloadValue('sort', 'newest'));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 10;
        }

        $accessibleIds = self::getViewableProjectIds();

        $query = WorkspaceDocument::with(['project:id,code,title', 'author:id,name,email', 'documentType:id,slug,name,short_code,badge_class'])
            ->withCount('versions')
            ->when(DocumentCommentService::hasCommentsTable(), fn ($q) => $q->withCount('comments'))
            ->tap(fn ($q) => self::applyDocTypeSlugFilter($q, $docType))
            ->when($accessibleIds !== null, fn ($q) => $q->where(function ($sub) use ($accessibleIds) {
                $sub->whereIn('project_id', $accessibleIds ?: [0])->orWhereNull('project_id');
            }))
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->when($search !== '', function ($q) use ($search) {
                $hasCols = self::hasDocumentFileColumns();
                $hasCms = self::hasDocumentCmsColumns();
                $q->where(function ($sub) use ($search, $hasCols, $hasCms) {
                    $sub->where('doc_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('content_json', 'like', "%{$search}%");
                    if ($hasCols) {
                        $sub->orWhere('filename', 'like', "%{$search}%");
                    }
                    if ($hasCms) {
                        $sub->orWhere('content_body', 'like', "%{$search}%");
                    }
                });
            });

        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('id'),
        };

        $documents = $query->paginate($perPage);

        return ResponseContract::success_ok('Data kategori dokumen dimuat.', [
            'docType' => $docType,
            'documents' => $documents,
        ]);
    }

    /**
     * Menyimpan dokumen baru beserta snapshot versi awal ke workspace_documents & workspace_document_versions.
     */
    public function store(): array
    {
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', 'other')));
        $prefix = strtoupper(substr(preg_replace('/[^a-zA-Z]/', '', $docType) ?: 'DOC', 0, 3));

        $nextNumber = WorkspaceDocument::count() + 1;
        do {
            $docCode = 'DOC-' . $prefix . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = WorkspaceDocument::where('doc_code', $docCode)->exists();
            $nextNumber++;
        } while ($exists);

        $version = trim((string) $this->getPayloadValue('latest_version', 'v1.0.0'));
        if ($version === '') {
            $version = 'v1.0.0';
        }
        if (! Str::startsWith($version, 'v')) {
            $version = 'v' . $version;
        }

        $templateId = (int) $this->getPayloadValue('template_id', 0);
        $rawCmsBody = (string) $this->getPayloadValue('content_body', '');
        if (trim($rawCmsBody) === '' && $templateId > 0) {
            $tpl = self::hasCmsTemplateTables()
                ? WorkspaceCmsTemplate::find($templateId)
                : (self::hasDocumentTemplateTable() ? WorkspaceDocumentTemplate::find($templateId) : null);

            if ($tpl) {
                $rawCmsBody = (string) $tpl->content_body;
            }
        }

        $cmsBody = self::sanitizeCmsHtml($rawCmsBody);
        $hasFileUpload = (bool) $this->getPayloadValue('file_path');

        $contentMode = strtolower(trim((string) $this->getPayloadValue('content_mode', '')));
        if (! in_array($contentMode, ['file', 'cms', 'hybrid'], true)) {
            if ($hasFileUpload && $cmsBody !== '') {
                $contentMode = 'hybrid';
            } elseif ($hasFileUpload) {
                $contentMode = 'file';
            } else {
                $contentMode = 'cms';
            }
        }

        $defaultFilename = $hasFileUpload
            ? $this->getPayloadValue('filename', 'document.pdf')
            : ($contentMode === 'cms' ? strtolower($docCode) . '.html' : $this->getPayloadValue('filename', 'document.pdf'));

        $cmsBytes = strlen($cmsBody);
        $defaultSizeLabel = $hasFileUpload
            ? $this->getPayloadValue('size_label', '0 KB')
            : ($cmsBytes > 0 ? max(1, (int) round($cmsBytes / 1024)) . ' KB' : '-');

        $contentJson = [
            'content_mode' => $contentMode,
            'cms_body' => $cmsBody,
            'filename' => $defaultFilename,
            'file_path' => $this->getPayloadValue('file_path'),
            'size_bytes' => $hasFileUpload ? (int) $this->getPayloadValue('size_bytes', 0) : $cmsBytes,
            'size_label' => $defaultSizeLabel,
            'mime_type' => $hasFileUpload ? $this->getPayloadValue('mime_type', 'application/octet-stream') : 'text/html',
            'notes' => $this->getPayloadValue('notes', ''),
        ];

        $authorId = $this->getPayloadValue('author_id') ?: auth()->id();

        $attributes = [
            'project_id' => $this->getPayloadValue('project_id') ? (int) $this->getPayloadValue('project_id') : null,
            'doc_type' => $docType,
            'doc_code' => $docCode,
            'title' => trim((string) $this->getPayloadValue('title')),
            'latest_version' => $version,
            'status' => 'Published',
            'content_json' => $contentJson,
            'author_id' => $authorId,
        ];

        if (self::hasDocumentFileColumns()) {
            $attributes['filename'] = $contentJson['filename'];
            $attributes['file_path'] = $contentJson['file_path'];
            $attributes['size_bytes'] = $contentJson['size_bytes'];
            $attributes['size_label'] = $contentJson['size_label'];
        }

        if (self::hasDocumentCmsColumns()) {
            $attributes['content_mode'] = $contentMode;
            $attributes['content_body'] = $cmsBody;
        }

        $document = WorkspaceDocument::create($attributes);

        WorkspaceDocumentVersion::create([
            'document_id' => $document->id,
            'version' => $version,
            'changelog' => trim((string) $this->getPayloadValue('notes', '')) ?: 'Initial upload via Kanban Task Repository.',
            'snapshot_json' => $contentJson,
            'released_by' => $authorId,
            'released_at' => now(),
        ]);

        return ResponseContract::created("Dokumen '{$document->title}' berhasil diunggah ({$docCode}).", $document);
    }

    /**
     * Memperbarui metadata atau berkas dokumen serta mencatat versi baru bila versi berubah.
     */
    public function update(): array
    {
        $document = WorkspaceDocument::find((int) $this->getPayloadValue('document_id'));

        if (! $document) {
            return ResponseContract::not_found('Dokumen tidak ditemukan.');
        }

        $oldVersion = $document->latest_version;
        $newVersion = trim((string) $this->getPayloadValue('latest_version', $oldVersion));
        if ($newVersion !== '' && ! Str::startsWith($newVersion, 'v')) {
            $newVersion = 'v' . $newVersion;
        }

        $contentJson = is_array($document->content_json) ? $document->content_json : [];

        $cmsBodyInput = $this->getPayloadValue('content_body');
        if ($cmsBodyInput !== null) {
            $cmsBody = self::sanitizeCmsHtml((string) $cmsBodyInput);
            $contentJson['cms_body'] = $cmsBody;
        } else {
            $cmsBody = $document->resolveContentBody();
        }

        if ($this->getPayloadValue('filename')) {
            $contentJson['filename'] = $this->getPayloadValue('filename');
            $contentJson['file_path'] = $this->getPayloadValue('file_path');
            $contentJson['size_bytes'] = (int) $this->getPayloadValue('size_bytes', 0);
            $contentJson['size_label'] = $this->getPayloadValue('size_label', '0 KB');
            $contentJson['mime_type'] = $this->getPayloadValue('mime_type', 'application/octet-stream');
        }

        $hasFile = ! empty($contentJson['file_path']);
        $hasCms = trim($cmsBody) !== '';
        $explicitMode = strtolower(trim((string) $this->getPayloadValue('content_mode', '')));
        if (in_array($explicitMode, ['file', 'cms', 'hybrid'], true)) {
            $contentMode = $explicitMode;
        } elseif ($hasFile && $hasCms) {
            $contentMode = 'hybrid';
        } elseif ($hasCms) {
            $contentMode = 'cms';
        } elseif ($hasFile) {
            $contentMode = 'file';
        } else {
            $contentMode = $document->resolveContentMode();
        }
        $contentJson['content_mode'] = $contentMode;
        if ($this->getPayloadValue('notes') !== null) {
            $contentJson['notes'] = (string) $this->getPayloadValue('notes');
        }

        $updateData = [
            'project_id' => $this->getPayloadValue('project_id') ? (int) $this->getPayloadValue('project_id') : $document->project_id,
            'title' => trim((string) $this->getPayloadValue('title', $document->title)),
            'latest_version' => $newVersion ?: $oldVersion,
            'status' => (string) $this->getPayloadValue('status', $document->status),
            'content_json' => $contentJson,
        ];

        if (self::hasDocumentFileColumns() && $this->getPayloadValue('filename')) {
            $updateData['filename'] = $contentJson['filename'];
            $updateData['file_path'] = $contentJson['file_path'];
            $updateData['size_bytes'] = $contentJson['size_bytes'];
            $updateData['size_label'] = $contentJson['size_label'];
        }

        if (self::hasDocumentCmsColumns()) {
            $updateData['content_mode'] = $contentMode;
            $updateData['content_body'] = $cmsBody;
        }

        $document->update($updateData);

        if ($newVersion !== '' && $newVersion !== $oldVersion) {
            WorkspaceDocumentVersion::updateOrCreate(
                [
                    'document_id' => $document->id,
                    'version' => $newVersion,
                ],
                [
                    'changelog' => trim((string) $this->getPayloadValue('notes', '')) ?: "Updated to {$newVersion}.",
                    'snapshot_json' => $contentJson,
                    'released_by' => $this->getPayloadValue('author_id') ?: auth()->id(),
                    'released_at' => now(),
                ]
            );
        }

        return ResponseContract::success_ok("Dokumen '{$document->doc_code}' berhasil diperbarui.", $document);
    }

    /**
     * Mengambil detail lengkap satu dokumen beserta proyek, pembuat, dan riwayat versi untuk halaman CMS View.
     */
    public function get_detail(): array
    {
        $documentId = (int) $this->getPayloadValue('document_id', 0);
        $document = WorkspaceDocument::with([
            'project:id,code,title',
            'author:id,name,email',
            'versions.releaser:id,name',
        ])
            ->when(DocumentCommentService::hasCommentsTable(), fn ($q) => $q->withCount('comments'))
            ->find($documentId);

        if (! $document) {
            return ResponseContract::not_found('Dokumen tidak ditemukan.');
        }

        return ResponseContract::success_ok('Detail dokumen dimuat.', [
            'document' => $document,
        ]);
    }

    /**
     * Menghapus dokumen secara soft-delete dari workspace_documents.
     */
    public function destroy(): array
    {
        $document = WorkspaceDocument::find((int) $this->getPayloadValue('document_id'));

        if (! $document) {
            return ResponseContract::not_found('Dokumen tidak ditemukan.');
        }

        $document->delete();

        return ResponseContract::success_ok("Dokumen '{$document->doc_code}' berhasil dihapus.");
    }

    /**
     * Mengambil riwayat versi dokumen (workspace_document_versions) beserta ringkasan KPI dan data Matrix/Tree.
     */
    public function get_versions(): array
    {
        $docCode = trim((string) $this->getPayloadValue('doc', ''));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $search = trim((string) $this->getPayloadValue('search', ''));
        $viewMode = $this->getPayloadValue('view', 'matrix') === 'tree' ? 'tree' : 'matrix';
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 15, 25, 50], true)) {
            $perPage = 10;
        }

        $accessibleIds = self::getViewableProjectIds();

        $docScope = function ($dq) use ($docCode, $docType, $projectId, $search, $accessibleIds) {
            $dq->whereNull('deleted_at');
            if ($accessibleIds !== null) {
                $dq->where(function ($sub) use ($accessibleIds) {
                    $sub->whereIn('project_id', $accessibleIds ?: [0])->orWhereNull('project_id');
                });
            }
            if ($docCode !== '') {
                $dq->where('doc_code', $docCode);
            }
            if ($docType !== '' && $docType !== 'all') {
                self::applyDocTypeSlugFilter($dq, $docType);
            }
            if ($projectId > 0) {
                $dq->where('project_id', $projectId);
            }
            if ($search !== '') {
                $dq->where(function ($sub) use ($search) {
                    $sub->where('doc_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            }
        };

        $versions = null;
        $matrixDocs = null;

        if ($viewMode === 'tree') {
            $versions = WorkspaceDocumentVersion::with([
                'document' => fn ($q) => $q->with('project:id,code,title')
                    ->when(DocumentCommentService::hasCommentsTable(), fn ($cq) => $cq->withCount('comments')),
                'releaser:id,name',
            ])
                ->whereHas('document', $docScope)
                ->orderByDesc('id')
                ->paginate($perPage);
        } else {
            $docQuery = WorkspaceDocument::with([
                'project:id,code,title',
                'author:id,name',
                'documentType:id,slug,name,short_code',
                'versions' => fn ($vq) => $vq->with('releaser:id,name'),
            ])->when(DocumentCommentService::hasCommentsTable(), fn ($cq) => $cq->withCount('comments'));
            $docScope($docQuery);
            $matrixDocs = $docQuery->orderByDesc('updated_at')->paginate($perPage);
        }

        if (self::isDocumentDocTypeNumericFk()) {
            $rawCounts = WorkspaceDocument::selectRaw('doc_type, COUNT(*) as total')
                ->groupBy('doc_type')
                ->pluck('total', 'doc_type');
            $idToSlug = WorkspaceDocumentType::pluck('slug', 'id');
            $typeCounts = [];
            foreach ($rawCounts as $typeId => $total) {
                $slug = strtolower((string) ($idToSlug->get((int) $typeId) ?? 'other'));
                $typeCounts[$slug] = ($typeCounts[$slug] ?? 0) + (int) $total;
            }
        } else {
            $typeCounts = WorkspaceDocument::selectRaw('LOWER(doc_type) as doc_type, COUNT(*) as total')
                ->groupByRaw('LOWER(doc_type)')
                ->pluck('total', 'doc_type')
                ->toArray();
        }

        $latestRelease = WorkspaceDocumentVersion::with('releaser:id,name')
            ->whereHas('document', fn ($q) => $q->whereNull('deleted_at'))
            ->orderByDesc('id')
            ->first();

        return ResponseContract::success_ok('Riwayat versi dokumen dimuat.', [
            'viewMode' => $viewMode,
            'versions' => $versions,
            'matrixDocs' => $matrixDocs,
            'documents' => WorkspaceDocument::with('documentType:id,slug')->when($accessibleIds !== null, fn ($q) => $q->where(function ($sub) use ($accessibleIds) {
                $sub->whereIn('project_id', $accessibleIds ?: [0])->orWhereNull('project_id');
            }))->orderBy('doc_code')->get(['id', 'doc_code', 'title', 'doc_type', 'latest_version']),
            'projects' => WorkspaceProject::when($accessibleIds !== null, fn ($q) => $q->whereIn('id', $accessibleIds ?: [0]))
                ->orderBy('title')
                ->get(['id', 'code', 'title']),
            'typeCounts' => $typeCounts,
            'kpis' => [
                'totalDocs' => WorkspaceDocument::count(),
                'totalRevisions' => WorkspaceDocumentVersion::whereHas('document', fn ($q) => $q->whereNull('deleted_at'))->count(),
                'activeProjects' => WorkspaceDocument::whereNotNull('project_id')->distinct('project_id')->count('project_id'),
                'latestRelease' => $latestRelease,
            ],
        ]);
    }

    /**
     * Merilis versi baru (semantic bump major/minor/patch atau versi kustom) untuk sebuah dokumen.
     */
    public function bumpVersion(): array
    {
        $document = WorkspaceDocument::find((int) $this->getPayloadValue('document_id'));

        if (! $document) {
            return ResponseContract::not_found('Dokumen tidak ditemukan.');
        }

        $bumpType = (string) $this->getPayloadValue('bump_type', 'patch');
        $customVersion = trim((string) $this->getPayloadValue('version', ''));

        if ($customVersion !== '') {
            $nextVersion = Str::startsWith($customVersion, 'v') ? $customVersion : 'v' . $customVersion;
        } else {
            $clean = ltrim((string) $document->latest_version, 'vV');
            $parts = array_pad(array_map('intval', explode('.', $clean)), 3, 0);
            if ($bumpType === 'major') {
                $parts = [$parts[0] + 1, 0, 0];
            } elseif ($bumpType === 'minor') {
                $parts = [$parts[0], $parts[1] + 1, 0];
            } else {
                $parts = [$parts[0], $parts[1], $parts[2] + 1];
            }
            $nextVersion = 'v' . implode('.', $parts);
        }

        $exists = WorkspaceDocumentVersion::where('document_id', $document->id)
            ->where('version', $nextVersion)
            ->exists();

        if ($exists) {
            return ResponseContract::bad_request("Versi {$nextVersion} sudah ada untuk dokumen {$document->doc_code}.");
        }

        $changelog = trim((string) $this->getPayloadValue('changelog', '')) ?: "Rilis versi {$nextVersion}.";
        $releasedBy = $this->getPayloadValue('released_by') ?: auth()->id();

        $document->update([
            'latest_version' => $nextVersion,
            'status' => 'Published',
        ]);

        $versionRow = WorkspaceDocumentVersion::create([
            'document_id' => $document->id,
            'version' => $nextVersion,
            'changelog' => $changelog,
            'snapshot_json' => $document->content_json,
            'released_by' => $releasedBy,
            'released_at' => now(),
        ]);

        return ResponseContract::created("Versi {$nextVersion} berhasil dirilis untuk {$document->doc_code}.", $versionRow);
    }
}
