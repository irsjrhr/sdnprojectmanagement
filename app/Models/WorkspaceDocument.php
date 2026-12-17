<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkspaceDocument extends Model
{
    protected $connection = 'db_sdnprojectmanagement';

    protected $table = 'workspace_documents';

    protected $fillable = [
        'project_id',
        'doc_type',
        'doc_code',
        'title',
        'latest_version',
        'status',
        'content_mode',
        'content_body',
        'filename',
        'file_path',
        'size_bytes',
        'size_label',
        'content_json',
        'author_id',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'content_json' => 'array',
    ];

    public function resolveContentMode(): string
    {
        $content = is_array($this->content_json) ? $this->content_json : [];
        $mode = strtolower(trim((string) ($this->content_mode ?: ($content['content_mode'] ?? 'file'))));

        return in_array($mode, ['file', 'cms', 'hybrid'], true) ? $mode : 'file';
    }

    public function resolveContentBody(): string
    {
        $content = is_array($this->content_json) ? $this->content_json : [];

        return (string) ($this->content_body ?? ($content['cms_body'] ?? ''));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkspaceProject::class, 'project_id');
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(WorkspaceDocumentType::class, 'doc_type');
    }

    /**
     * Mengembalikan slug tipe dokumen (mis. 'brd', 'prd') baik saat doc_type berisi FK ID maupun string lama.
     */
    public function resolveDocTypeSlug(): string
    {
        $raw = $this->getRawOriginal('doc_type') ?? $this->attributes['doc_type'] ?? '';
        if (is_numeric($raw) && (int) $raw > 0) {
            if ($this->relationLoaded('documentType') && $this->documentType) {
                return strtolower((string) $this->documentType->slug);
            }

            return strtolower((string) (WorkspaceDocumentType::where('id', (int) $raw)->value('slug') ?? 'other'));
        }

        return strtolower(trim((string) $raw));
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentVersion::class, 'document_id')->orderByDesc('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(WorkspaceDocumentComment::class, 'target_id')
            ->where('target_type', WorkspaceDocumentComment::TARGET_DOCUMENT);
    }
}
