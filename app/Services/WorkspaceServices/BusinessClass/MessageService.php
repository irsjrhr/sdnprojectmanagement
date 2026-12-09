<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\User;
use App\Models\WorkspaceMessage;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class MessageService extends BaseBusinessService
{
    /**
     * Mengambil daftar user, proyek, dan task untuk kanal percakapan & pesan baru.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter pesan dimuat.', [
            'users' => User::orderBy('name')->get(['id', 'name', 'email']),
            'projects' => WorkspaceProject::orderBy('title')->get(['id', 'code', 'title']),
            'tasks' => WorkspaceTask::orderByDesc('id')->limit(100)->get(['id', 'project_id', 'task_code', 'title']),
        ]);
    }

    /**
     * Mengambil daftar pesan percakapan berdasarkan channel proyek atau direct message.
     */
    public function get_data(): array
    {
        $currentUserId = (int) ($this->getPayloadValue('current_user_id') ?: auth()->id());
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $peerId = trim((string) $this->getPayloadValue('peer_id', ''));
        $search = trim((string) $this->getPayloadValue('search', ''));

        $query = WorkspaceMessage::with(['sender:id,name,email', 'receiver:id,name,email', 'project:id,code,title', 'task:id,task_code,title'])
            ->when($projectId !== '', fn ($q) => $q->where('project_id', (int) $projectId))
            ->when($peerId !== '', function ($q) use ($currentUserId, $peerId) {
                $peer = (int) $peerId;
                $q->where(function ($sub) use ($currentUserId, $peer) {
                    $sub->where(function ($a) use ($currentUserId, $peer) {
                        $a->where('sender_id', $currentUserId)->where('receiver_id', $peer);
                    })->orWhere(function ($b) use ($currentUserId, $peer) {
                        $b->where('sender_id', $peer)->where('receiver_id', $currentUserId);
                    });
                });
            })
            ->when($search !== '', fn ($q) => $q->where('body', 'like', "%{$search}%"))
            ->orderBy('id');

        $messages = $query->limit(150)->get();

        // Tandai pesan masuk ke user aktif sebagai telah dibaca
        if ($currentUserId > 0 && $peerId !== '') {
            WorkspaceMessage::where('receiver_id', $currentUserId)
                ->where('sender_id', (int) $peerId)
                ->whereNull('read_at')
                ->update(['read_at' => now()]);
        }

        return ResponseContract::success_ok('Data pesan dimuat.', [
            'messages' => $messages,
        ]);
    }

    /**
     * Mengirim pesan baru ke channel proyek atau direct message user.
     */
    public function store(): array
    {
        $senderId = (int) ($this->getPayloadValue('sender_id') ?: auth()->id());
        $receiverId = $this->getPayloadValue('receiver_id') ? (int) $this->getPayloadValue('receiver_id') : null;
        $projectId = $this->getPayloadValue('project_id') ? (int) $this->getPayloadValue('project_id') : null;

        if (! $receiverId && $projectId) {
            $receiverId = (int) (\App\Models\WorkspaceProject::where('id', $projectId)->value('lead_user_id') ?: $senderId);
        }

        if (! $receiverId) {
            return ResponseContract::bad_request('Pilih kontak penerima atau channel proyek terlebih dahulu sebelum mengirim pesan.');
        }

        $message = WorkspaceMessage::create([
            'sender_id' => $senderId,
            'receiver_id' => $receiverId,
            'project_id' => $projectId,
            'task_id' => $this->getPayloadValue('task_id') ? (int) $this->getPayloadValue('task_id') : null,
            'body' => trim((string) $this->getPayloadValue('body')),
        ]);

        return ResponseContract::created('Pesan berhasil dikirim.', $message);
    }

    /**
     * Menghapus pesan dari percakapan.
     */
    public function destroy(): array
    {
        $message = WorkspaceMessage::find((int) $this->getPayloadValue('message_id'));

        if (! $message) {
            return ResponseContract::not_found('Pesan tidak ditemukan.');
        }

        $message->delete();

        return ResponseContract::success_ok('Pesan berhasil dihapus.');
    }
}
