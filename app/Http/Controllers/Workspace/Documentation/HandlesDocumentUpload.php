<?php

namespace App\Http\Controllers\Workspace\Documentation;

use App\Models\WorkspaceDocument;
use Illuminate\Http\Request;

trait HandlesDocumentUpload
{
    /**
     * Memvalidasi input metadata dokumen (dan file/konten opsional) lalu menyusun payload untuk DocumentFacade.
     *
     * @return array<string, mixed>
     */
    protected function validateAndBuildDocumentPayload(Request $request, string $docType, ?WorkspaceDocument $existing = null): array
    {
        $isUpdate = $existing !== null;
        $rules = [
            'project_id' => 'nullable|integer|exists:db_sdnprojectmanagement.workspace_projects,id',
            'title' => 'required|string|max:200',
            'latest_version' => 'nullable|string|max:30',
            'notes' => 'nullable|string|max:1000',
            'template_id' => 'nullable|integer',
            'content_mode' => 'nullable|in:file,cms,hybrid',
            'content_body' => 'nullable|string',
            'document_file' => 'nullable|file|max:102400',
        ];

        if ($isUpdate) {
            $rules['status'] = 'nullable|in:Draft,Published,Archived';
        }

        $validated = $request->validate($rules);

        $payload = [
            'project_id' => $validated['project_id'] ?? ($existing?->project_id),
            'doc_type' => $docType,
            'title' => $validated['title'],
            'latest_version' => $validated['latest_version'] ?? ($existing?->latest_version ?? 'v1.0.0'),
            'notes' => $validated['notes'] ?? ($isUpdate ? null : ''),
            'template_id' => $validated['template_id'] ?? null,
            'author_id' => $request->user()?->id,
        ];

        if (array_key_exists('content_mode', $validated) && $validated['content_mode'] !== null) {
            $payload['content_mode'] = $validated['content_mode'];
        }
        if (array_key_exists('content_body', $validated) && $validated['content_body'] !== null) {
            $payload['content_body'] = $validated['content_body'];
        }

        if ($existing) {
            $payload['document_id'] = $existing->id;
            $payload['status'] = $validated['status'] ?? $existing->status;
        }

        if ($request->hasFile('document_file')) {
            $file = $request->file('document_file');
            $bytes = (int) $file->getSize();
            $payload['filename'] = $file->getClientOriginalName();
            $payload['file_path'] = $file->store('workspace/documents', 'public');
            $payload['size_bytes'] = $bytes;
            $payload['size_label'] = $bytes >= 1048576
                ? number_format($bytes / 1048576, 1) . ' MB'
                : max(1, (int) round($bytes / 1024)) . ' KB';
            $payload['mime_type'] = $file->getClientMimeType();
        }

        return $payload;
    }
}
