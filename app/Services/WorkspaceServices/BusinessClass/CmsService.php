<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceCmsTemplate;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceDocumentTemplate;
use App\Models\WorkspaceProject;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CmsService extends BaseBusinessService
{
    public const SOURCE_DOCUMENTS = 'documents';

    public const SOURCE_TEMPLATES = 'templates';

    public const SOURCE_PROJECTS = 'projects';

    protected static ?bool $hasProjectOverviewCol = null;

    /**
     * Memetakan doc_source ke definisi sumber tabel & metadata.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function sourceMap(): array
    {
        return [
            self::SOURCE_DOCUMENTS => [
                'label' => 'Workspace Document',
                'model' => WorkspaceDocument::class,
                'table' => 'workspace_documents',
            ],
            self::SOURCE_TEMPLATES => [
                'label' => 'CMS Template',
                'model' => WorkspaceCmsTemplate::class,
                'table' => 'workspace_cms_templates',
            ],
            self::SOURCE_PROJECTS => [
                'label' => 'Project Overview',
                'model' => WorkspaceProject::class,
                'table' => 'workspace_projects',
            ],
        ];
    }

    /**
     * Memeriksa apakah kolom overview_body sudah tersedia di tabel workspace_projects.
     */
    public static function hasProjectOverviewColumn(): bool
    {
        if (self::$hasProjectOverviewCol === null) {
            self::$hasProjectOverviewCol = Schema::connection('db_sdnprojectmanagement')
                ->hasColumn('workspace_projects', 'overview_body');
        }

        return self::$hasProjectOverviewCol;
    }

    /**
     * Mengambil data record dari sumber tabel yang sesuai untuk ditampilkan di CMS Editor.
     */
    public function get_editor_data(): array
    {
        $docSource = strtolower(trim((string) $this->getPayloadValue('doc_source', '')));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $id = (int) $this->getPayloadValue('id', 0);

        if (! isset(self::sourceMap()[$docSource])) {
            return ResponseContract::bad_request("Sumber dokumen '{$docSource}' tidak dikenali.");
        }

        if ($id <= 0) {
            return ResponseContract::bad_request('Parameter ?id={id_doc} wajib diisi dan valid.');
        }

        if ($docSource === self::SOURCE_TEMPLATES) {
            if (DocumentService::hasCmsTemplateTables()) {
                $template = WorkspaceCmsTemplate::with('documentTypes:id,slug')->find($id);
                if (! $template) {
                    return ResponseContract::not_found('Template CMS tidak ditemukan.');
                }

                $linkedSlugs = $template->documentTypes->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
                $recordType = $docType !== '' && in_array($docType, $linkedSlugs, true)
                    ? $docType
                    : ($linkedSlugs[0] ?? 'other');

                if ($docType !== '' && ! empty($linkedSlugs) && ! in_array($docType, $linkedSlugs, true)) {
                    return ResponseContract::bad_request("Tipe dokumen '{$docType}' tidak terhubung dengan template ini.");
                }
            } else {
                $template = WorkspaceDocumentTemplate::find($id);
                if (! $template) {
                    return ResponseContract::not_found('Template dokumen tidak ditemukan.');
                }

                $recordType = strtolower((string) $template->doc_type);
                if ($docType !== '' && $recordType !== $docType) {
                    return ResponseContract::bad_request("Tipe dokumen '{$docType}' tidak cocok dengan template ({$recordType}).");
                }
            }

            return ResponseContract::success_ok('Data CMS template dimuat.', [
                'docSource' => $docSource,
                'docType' => $recordType,
                'id' => (int) $template->id,
                'code' => (string) $template->template_code,
                'title' => (string) $template->title,
                'subtitle' => (string) ($template->description ?: 'Editor Template Konten CMS'),
                'contentBody' => (string) ($template->content_body ?? ''),
                'backUrl' => route('workspace.documentation.document-templates'),
                'backLabel' => 'Kembali ke Document Templates',
                'supportsTemplates' => false,
                'projectId' => null,
            ]);
        }

        if ($docSource === self::SOURCE_PROJECTS) {
            $project = WorkspaceProject::find($id);
            if (! $project) {
                return ResponseContract::not_found('Proyek tidak ditemukan.');
            }

            if ($docType !== '' && $docType !== 'overview') {
                return ResponseContract::bad_request("Tipe CMS proyek '{$docType}' tidak valid. Gunakan 'overview'.");
            }

            return ResponseContract::success_ok('Data CMS overview proyek dimuat.', [
                'docSource' => $docSource,
                'docType' => 'overview',
                'id' => (int) $project->id,
                'code' => (string) $project->code,
                'title' => (string) $project->title,
                'subtitle' => 'Project Overview — ' . ($project->category ?: 'Workspace Project'),
                'contentBody' => $project->resolveOverviewBody(),
                'backUrl' => route('workspace.kanban-task', ['project_id' => $project->id, 'tab' => 'overview-async']),
                'backLabel' => 'Kembali ke Project Overview',
                'supportsTemplates' => true,
                'projectId' => (int) $project->id,
            ]);
        }

        $document = WorkspaceDocument::with(['project:id,code,title', 'documentType:id,slug,name'])->find($id);
        if (! $document) {
            return ResponseContract::not_found('Dokumen tidak ditemukan.');
        }

        $recordType = $document->resolveDocTypeSlug();
        if ($docType !== '' && $recordType !== $docType) {
            return ResponseContract::bad_request("Tipe dokumen '{$docType}' tidak cocok dengan dokumen ({$recordType}).");
        }

        $backUrl = match ($recordType) {
            'brd' => route('workspace.documentation.brd'),
            'fsd' => route('workspace.documentation.fsd'),
            'prd' => route('workspace.documentation.prd'),
            'erd' => route('workspace.documentation.erd'),
            'blueprint' => route('workspace.documentation.blueprints'),
            default => route('workspace.documentation.tracking-version'),
        };

        return ResponseContract::success_ok('Data CMS dokumen dimuat.', [
            'docSource' => $docSource,
            'docType' => $recordType,
            'id' => (int) $document->id,
            'code' => (string) $document->doc_code,
            'title' => (string) $document->title,
            'subtitle' => $document->project ? ($document->project->code . ' — ' . $document->project->title) : 'Workspace Global',
            'contentBody' => $document->resolveContentBody(),
            'backUrl' => $backUrl,
            'backLabel' => 'Kembali ke Master ' . strtoupper($recordType),
            'supportsTemplates' => true,
            'projectId' => $document->project_id ? (int) $document->project_id : null,
        ]);
    }

    /**
     * Memperbarui konten HTML CMS ke tabel sumber terkait melalui Model & Observer.
     */
    public function update_content(): array
    {
        $docSource = strtolower(trim((string) $this->getPayloadValue('doc_source', '')));
        $docType = strtolower(trim((string) $this->getPayloadValue('doc_type', '')));
        $id = (int) $this->getPayloadValue('id', 0);
        $contentBody = (string) $this->getPayloadValue('content_body', '');
        $userId = $this->getPayloadValue('user_id') ?? auth()->id();

        if (! isset(self::sourceMap()[$docSource])) {
            return ResponseContract::bad_request("Sumber dokumen '{$docSource}' tidak dikenali.");
        }

        if ($docSource === self::SOURCE_TEMPLATES) {
            if (DocumentService::hasCmsTemplateTables()) {
                $template = WorkspaceCmsTemplate::with('documentTypes:id,slug')->find($id);
                if (! $template) {
                    return ResponseContract::not_found('Template CMS tidak ditemukan.');
                }

                $linkedSlugs = $template->documentTypes->pluck('slug')->map(fn ($s) => strtolower((string) $s))->all();
                if ($docType !== '' && ! empty($linkedSlugs) && ! in_array($docType, $linkedSlugs, true)) {
                    throw ValidationException::withMessages([
                        'doc_type' => 'Tipe template tidak terhubung dengan record CMS template ini.',
                    ]);
                }
            } else {
                $template = WorkspaceDocumentTemplate::find($id);
                if (! $template) {
                    return ResponseContract::not_found('Template dokumen tidak ditemukan.');
                }

                if ($docType !== '' && strtolower((string) $template->doc_type) !== $docType) {
                    throw ValidationException::withMessages([
                        'doc_type' => 'Tipe template tidak sesuai dengan record.',
                    ]);
                }
            }

            $template->update([
                'content_body' => $contentBody,
                'updated_by' => $userId ? (int) $userId : null,
            ]);

            return ResponseContract::success_ok("Konten template '{$template->template_code}' berhasil disimpan.", [
                'id' => (int) $template->id,
                'content_body' => $contentBody,
                'updated_at' => $template->updated_at?->format('d M Y, H:i'),
            ]);
        }

        if ($docSource === self::SOURCE_PROJECTS) {
            $project = WorkspaceProject::find($id);
            if (! $project) {
                return ResponseContract::not_found('Proyek tidak ditemukan.');
            }

            if ($docType !== '' && $docType !== 'overview') {
                throw ValidationException::withMessages([
                    'doc_type' => 'Tipe CMS proyek tidak sesuai.',
                ]);
            }

            if (! self::hasProjectOverviewColumn()) {
                return ResponseContract::bad_request('Kolom overview_body belum tersedia pada tabel workspace_projects. Jalankan DDL terlebih dahulu.');
            }

            $project->update([
                'overview_body' => $contentBody,
            ]);

            return ResponseContract::success_ok("Konten Overview proyek '{$project->code}' berhasil disimpan.", [
                'id' => (int) $project->id,
                'content_body' => $contentBody,
                'updated_at' => $project->updated_at?->format('d M Y, H:i'),
            ]);
        }

        $document = WorkspaceDocument::with('documentType:id,slug')->find($id);
        if (! $document) {
            return ResponseContract::not_found('Dokumen tidak ditemukan.');
        }

        if ($docType !== '' && $document->resolveDocTypeSlug() !== $docType) {
            throw ValidationException::withMessages([
                'doc_type' => 'Tipe dokumen tidak sesuai dengan record.',
            ]);
        }

        $contentJson = is_array($document->content_json) ? $document->content_json : [];
        $hasFile = ! empty($document->file_path ?: ($contentJson['file_path'] ?? null));
        $nextMode = $hasFile ? 'hybrid' : 'cms';

        $contentJson['content_mode'] = $nextMode;
        $contentJson['cms_body'] = $contentBody;

        $updateData = [
            'content_json' => $contentJson,
        ];

        if (DocumentService::hasDocumentCmsColumns()) {
            $updateData['content_mode'] = $nextMode;
            $updateData['content_body'] = $contentBody;
        }

        $document->update($updateData);

        return ResponseContract::success_ok("Konten dokumen '{$document->doc_code}' berhasil disimpan.", [
            'id' => (int) $document->id,
            'content_mode' => $nextMode,
            'content_body' => $contentBody,
            'updated_at' => $document->updated_at?->format('d M Y, H:i'),
        ]);
    }
    /**
     * Memeriksa hak akses CMS untuk user terhadap {doc_source}, {doc_type}, dan record ID.
     */
    public static function authorizeForUser(?User $user, string $docSource, string $docType, int $id, bool $requireEdit = false): bool
    {
        if (! $user) {
            return false;
        }

        $projAuth = app(ProjectAuthorizationService::class);
        if ($projAuth->isSuperAdmin($user)) {
            return true;
        }

        $docSource = strtolower(trim($docSource));
        $docType = strtolower(trim($docType));

        if ($docSource === self::SOURCE_TEMPLATES) {
            return $requireEdit
                ? $user->can('workspace.documentation.templates.manage')
                : ($user->can('workspace.documentation.templates.manage') || $user->can('workspace.documentation.templates.view'));
        }

        if ($docSource === self::SOURCE_PROJECTS) {
            $project = WorkspaceProject::find($id);
            if (! $project) {
                return false;
            }

            if (! $user->can('workspace.kanban-task.view')) {
                return false;
            }

            return $requireEdit
                ? $projAuth->canPermissionInProject($user, (int) $project->id, ['overview.manage', 'setting.manage'])
                : $projAuth->canPermissionInProject($user, (int) $project->id, ['overview.view', 'overview.manage', 'setting.manage']);
        }

        if ($docSource === self::SOURCE_DOCUMENTS) {
            $doc = WorkspaceDocument::with('documentType:id,slug')->find($id);
            if (! $doc) {
                return false;
            }

            $docSlug = $doc->resolveDocTypeSlug();
            $moduleKey = $docSlug === 'blueprint' ? 'blueprints' : $docSlug;
            $hasAppAccess = $requireEdit
                ? ($user->can("workspace.documentation.{$moduleKey}.manage") || $user->can("workspace.documentation.{$moduleKey}.view"))
                : ($user->can("workspace.documentation.{$moduleKey}.view") || $user->can('workspace.kanban-task.view'));

            if (! $hasAppAccess) {
                return false;
            }

            if ($doc->project_id) {
                return $requireEdit
                    ? $projAuth->canPermissionInProject($user, (int) $doc->project_id, 'documentation.upload')
                    : $projAuth->canPermissionInProject($user, (int) $doc->project_id, 'documentation.view');
            }

            return true;
        }

        return false;
    }
}
