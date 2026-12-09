<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentVersion;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Str;

class DocumentService extends BaseBusinessService
{
    /**
     * Mengambil daftar dokumen proyek dari workspace_documents beserta jumlah revisinya.
     */
    public function get_data(): array
    {
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $search = trim((string) $this->getPayloadValue('search', ''));

        $allProjectDocs = WorkspaceDocument::with(['project:id,code,title', 'author:id,name,email'])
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
        $perPage = (int) $this->getPayloadValue('per_page', 5);
        if (! in_array($perPage, [5, 10, 25, 50], true)) {
            $perPage = 5;
        }

        $query = WorkspaceDocument::with(['project:id,code,title', 'author:id,name,email'])
            ->whereRaw('LOWER(doc_type) = ?', [$docType])
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('doc_code', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%")
                        ->orWhere('content_json', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id');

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
}
