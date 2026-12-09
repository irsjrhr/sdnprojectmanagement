<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceBoard;
use App\Models\WorkspaceBoardLink;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class BoardService extends BaseBusinessService
{
    /**
     * Mengambil daftar proyek & task untuk tautan relasi whiteboard.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter whiteboard dimuat.', [
            'projects' => WorkspaceProject::orderBy('title')->get(['id', 'code', 'title']),
            'tasks' => WorkspaceTask::orderByDesc('id')->limit(100)->get(['id', 'project_id', 'task_code', 'title']),
        ]);
    }

    /**
     * Mengambil daftar papan whiteboard beserta relasi project/task dari database.
     */
    public function get_data(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $search = trim((string) $this->getPayloadValue('search', ''));
        $perPage = (int) $this->getPayloadValue('per_page', 10);
        if (! in_array($perPage, [10, 25, 50], true)) {
            $perPage = 10;
        }

        $query = WorkspaceBoard::with(['creator:id,name', 'links.project:id,code,title', 'links.task:id,task_code,title'])
            ->when($projectId > 0, function ($q) use ($projectId) {
                $q->whereHas('links', fn ($lq) => $lq->where('project_id', $projectId));
            })
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id');

        return ResponseContract::success_ok('Data whiteboard dimuat.', [
            'boards' => $query->paginate($perPage),
        ]);
    }

    /**
     * Menyimpan papan whiteboard baru beserta opsional relasi project/task.
     */
    public function store(): array
    {
        $nextNum = WorkspaceBoard::withTrashed()->count() + 1;
        do {
            $code = 'BRD-' . str_pad((string) $nextNum, 3, '0', STR_PAD_LEFT);
            $exists = WorkspaceBoard::withTrashed()->where('code', $code)->exists();
            $nextNum++;
        } while ($exists);

        $board = WorkspaceBoard::create([
            'code' => trim((string) $this->getPayloadValue('code', '')) ?: $code,
            'name' => trim((string) $this->getPayloadValue('name')),
            'description' => $this->getPayloadValue('description'),
            'bg_pattern' => (string) $this->getPayloadValue('bg_pattern', 'bg-grid-dots'),
            'sticky_notes_json' => $this->getPayloadValue('sticky_notes_json', []),
            'drawings_json' => $this->getPayloadValue('drawings_json', []),
            'created_by' => $this->getPayloadValue('created_by') ?: auth()->id(),
        ]);

        $projectId = $this->getPayloadValue('project_id');
        $taskId = $this->getPayloadValue('task_id');
        if ($projectId || $taskId) {
            WorkspaceBoardLink::create([
                'board_id' => $board->id,
                'project_id' => $projectId ? (int) $projectId : null,
                'task_id' => $taskId ? (int) $taskId : null,
            ]);
        }

        return ResponseContract::created("Whiteboard '{$board->name}' berhasil dibuat.", $board);
    }

    /**
     * Memperbarui metadata, pola latar, sticky notes, atau gambar canvas whiteboard.
     */
    public function update(): array
    {
        $board = WorkspaceBoard::find((int) $this->getPayloadValue('board_id'));

        if (! $board) {
            return ResponseContract::not_found('Whiteboard tidak ditemukan.');
        }

        $board->update([
            'name' => trim((string) $this->getPayloadValue('name', $board->name)),
            'description' => $this->getPayloadValue('description', $board->description),
            'bg_pattern' => (string) $this->getPayloadValue('bg_pattern', $board->bg_pattern),
            'sticky_notes_json' => $this->getPayloadValue('sticky_notes_json', $board->sticky_notes_json),
            'drawings_json' => $this->getPayloadValue('drawings_json', $board->drawings_json),
        ]);

        return ResponseContract::success_ok("Whiteboard '{$board->name}' berhasil diperbarui.", $board);
    }

    /**
     * Menghapus papan whiteboard secara soft-delete.
     */
    public function destroy(): array
    {
        $board = WorkspaceBoard::find((int) $this->getPayloadValue('board_id'));

        if (! $board) {
            return ResponseContract::not_found('Whiteboard tidak ditemukan.');
        }

        $board->delete();

        return ResponseContract::success_ok("Whiteboard '{$board->name}' berhasil dihapus.");
    }
}
