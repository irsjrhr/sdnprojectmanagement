<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentVersion;
use App\Models\WorkspaceProject;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Str;

class DocumentService extends BaseBusinessService
{
    /**
     * Mengambil daftar proyek untuk dropdown filter & form unggah dokumen.
     */
    public function get_filters(): array
    {
        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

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
        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

        $allProjectDocs = WorkspaceDocument::with(['project:id,code,title', 'author:id,name,email'])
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

        $filteredDocs = $allProjectDocs->filter(function (WorkspaceDocument $doc) use ($docType, $search) {
            if ($docType !== '' && $docType !== 'all' && strtolower((string) $doc->doc_type) !== $docType) {
                return false;
            }
            if ($search !== '') {
                $content = is_array($doc->content_json) ? $doc->content_json : [];
                $haystack = mb_strtolower(implode(' ', [
                    $doc->doc_code ?? '',
                    $doc->title ?? '',
                    $content['filename'] ?? '',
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
            'brd' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'brd')->values(),
            'fsd' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'fsd')->values(),
            'prd' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'prd')->values(),
            'erd' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'erd')->values(),
            'blueprint' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'blueprint')->values(),
            'assets' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'assets')->values(),
            'other' => $allProjectDocs->filter(fn ($d) => strtolower((string) $d->doc_type) === 'other')->values(),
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

        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

        $query = WorkspaceDocument::with(['project:id,code,title', 'author:id,name,email'])
            ->whereRaw('LOWER(doc_type) = ?', [$docType])
            ->when($accessibleIds !== null, fn ($q) => $q->where(function ($sub) use ($accessibleIds) {
                $sub->whereIn('project_id', $accessibleIds ?: [0])->orWhereNull('project_id');
            }))
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('doc_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('content_json', 'like', "%{$search}%");
                });
            });

        match ($sort) {
            'oldest' => $query->orderBy('id'),
            'title' => $query->orderBy('title'),
            default => $query->orderByDesc('id'),
        };

        $documents = $query->paginate($perPage);

        $docIds = $documents->getCollection()->pluck('id')->filter()->values();
        $versionCounts = $docIds->isNotEmpty()
            ? WorkspaceDocumentVersion::whereIn('document_id', $docIds)
                ->selectRaw('document_id, COUNT(*) as total')
                ->groupBy('document_id')
                ->pluck('total', 'document_id')
            : collect();

        $documents->getCollection()->transform(function (WorkspaceDocument $doc) use ($versionCounts) {
            $doc->setAttribute('versions_count', (int) ($versionCounts->get($doc->id) ?? 1));

            return $doc;
        });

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

        $nextNumber = WorkspaceDocument::withTrashed()->count() + 1;
        do {
            $docCode = 'DOC-' . $prefix . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $exists = WorkspaceDocument::withTrashed()->where('doc_code', $docCode)->exists();
            $nextNumber++;
        } while ($exists);

        $version = trim((string) $this->getPayloadValue('latest_version', 'v1.0.0'));
        if ($version === '') {
            $version = 'v1.0.0';
        }
        if (! Str::startsWith($version, 'v')) {
            $version = 'v' . $version;
        }

        $contentJson = [
            'filename' => $this->getPayloadValue('filename', 'document.pdf'),
            'file_path' => $this->getPayloadValue('file_path'),
            'size_bytes' => (int) $this->getPayloadValue('size_bytes', 0),
            'size_label' => $this->getPayloadValue('size_label', '0 KB'),
            'mime_type' => $this->getPayloadValue('mime_type', 'application/octet-stream'),
            'notes' => $this->getPayloadValue('notes', ''),
        ];

        $authorId = $this->getPayloadValue('author_id') ?: auth()->id();

        $document = WorkspaceDocument::create([
            'project_id' => $this->getPayloadValue('project_id') ? (int) $this->getPayloadValue('project_id') : null,
            'doc_type' => $docType,
            'doc_code' => $docCode,
            'title' => trim((string) $this->getPayloadValue('title')),
            'latest_version' => $version,
            'status' => 'Published',
            'content_json' => $contentJson,
            'author_id' => $authorId,
        ]);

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
        if ($this->getPayloadValue('filename')) {
            $contentJson['filename'] = $this->getPayloadValue('filename');
            $contentJson['file_path'] = $this->getPayloadValue('file_path');
            $contentJson['size_bytes'] = (int) $this->getPayloadValue('size_bytes', 0);
            $contentJson['size_label'] = $this->getPayloadValue('size_label', '0 KB');
            $contentJson['mime_type'] = $this->getPayloadValue('mime_type', 'application/octet-stream');
        }
        if ($this->getPayloadValue('notes') !== null) {
            $contentJson['notes'] = (string) $this->getPayloadValue('notes');
        }

        $document->update([
            'project_id' => $this->getPayloadValue('project_id') ? (int) $this->getPayloadValue('project_id') : $document->project_id,
            'title' => trim((string) $this->getPayloadValue('title', $document->title)),
            'latest_version' => $newVersion ?: $oldVersion,
            'status' => (string) $this->getPayloadValue('status', $document->status),
            'content_json' => $contentJson,
        ]);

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

        $accessibleIds = app(ProjectAuthorizationService::class)->getAccessibleProjectIds(auth()->user());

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
                $dq->whereRaw('LOWER(doc_type) = ?', [$docType]);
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
                'document' => fn ($q) => $q->with('project:id,code,title'),
                'releaser:id,name',
            ])
                ->whereHas('document', $docScope)
                ->orderByDesc('id')
                ->paginate($perPage);
        } else {
            $docQuery = WorkspaceDocument::with([
                'project:id,code,title',
                'author:id,name',
                'versions' => fn ($vq) => $vq->with('releaser:id,name'),
            ]);
            $docScope($docQuery);
            $matrixDocs = $docQuery->orderByDesc('updated_at')->paginate($perPage);
        }

        $typeCounts = WorkspaceDocument::selectRaw('LOWER(doc_type) as doc_type, COUNT(*) as total')
            ->groupByRaw('LOWER(doc_type)')
            ->pluck('total', 'doc_type')
            ->toArray();

        $latestRelease = WorkspaceDocumentVersion::with('releaser:id,name')
            ->whereHas('document', fn ($q) => $q->whereNull('deleted_at'))
            ->orderByDesc('id')
            ->first();

        return ResponseContract::success_ok('Riwayat versi dokumen dimuat.', [
            'viewMode' => $viewMode,
            'versions' => $versions,
            'matrixDocs' => $matrixDocs,
            'documents' => WorkspaceDocument::when($accessibleIds !== null, fn ($q) => $q->where(function ($sub) use ($accessibleIds) {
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
