@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

<div class="d-flex flex-column gap-3" id="messagesThreadList">
    @forelse ($messages as $msg)
        @php
            $isMine = (int) $msg->sender_id === (int) ($currentUserId ?? 0);
            $senderName = $msg->sender->name ?? 'User';
            $initials = collect(explode(' ', $senderName))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
        @endphp
        <div class="d-flex {{ $isMine ? 'justify-content-end' : 'justify-content-start' }}">
            <div class="d-flex gap-2 {{ $isMine ? 'flex-row-reverse' : '' }}" style="max-width: 75%;">
                <div class="rounded-circle {{ $isMine ? 'bg-primary text-white' : 'bg-secondary-subtle text-dark' }} fw-bold d-flex align-items-center justify-content-center flex-shrink-0 fs-8" style="width: 34px; height: 34px;">
                    {{ $initials }}
                </div>
                <div class="p-3 rounded-4 border {{ $isMine ? 'bg-primary-subtle border-primary-subtle' : 'bg-white' }} shadow-2xs">
                    <div class="d-flex align-items-center justify-content-between gap-3 mb-1">
                        <strong class="fs-8 text-dark">{{ $senderName }}</strong>
                        <span class="fs-9 text-muted">{{ $msg->created_at ? $msg->created_at->format('d M H:i') : '-' }}</span>
                    </div>
                    <div class="fs-7 text-dark mb-1">{{ $msg->body }}</div>
                    @if ($msg->project || $msg->task)
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            @if ($msg->project)
                                <span class="badge bg-light text-dark border fs-9"><i class="fa-solid fa-folder text-primary me-1"></i>{{ $msg->project->title }}</span>
                            @endif
                            @if ($msg->task)
                                <span class="badge bg-light text-dark border fs-9"><i class="fa-solid fa-tag text-info me-1"></i>{{ $msg->task->task_code }}</span>
                            @endif
                        </div>
                    @endif
                    @if ($isMine)
                        <div class="d-flex align-items-center justify-content-end gap-2 mt-1">
                            <form action="{{ route('workspace.messages.destroy', $msg->id) }}" method="POST" class="d-inline form-delete-async" data-confirm="Hapus pesan ini?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-link btn-sm p-0 text-danger fs-9 text-decoration-none">Hapus</button>
                            </form>
                            <span class="fs-9" title="{{ $msg->read_at ? 'Dibaca ' . \Carbon\Carbon::parse($msg->read_at)->format('d M H:i') : 'Terkirim (Delivered)' }}">
                                @if ($msg->read_at)
                                    <i class="fa-solid fa-check-double text-primary"></i>
                                @else
                                    <i class="fa-solid fa-check-double text-secondary"></i>
                                @endif
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="text-center text-muted py-5 fs-7">
            <i class="fa-regular fa-comments fs-2 mb-2 d-block opacity-50"></i>
            Belum ada pesan pada percakapan ini. Mulai kirim pesan di bawah!
        </div>
    @endforelse
</div>
