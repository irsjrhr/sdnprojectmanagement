@php
$authId = (int) (auth()->id() ?? 0);
$isOwner = $authId > 0 && (int) $comment->user_id === $authId;
$canModify = $isOwner || !empty($canManage);
$isResolved = (bool) $comment->is_resolved;
@endphp
<div class="card border rounded-3 shadow-xs bg-white doc-comment-item doc-comment-root-box {{ $isResolved ? 'opacity-75 border-success-subtle' : '' }}" data-comment-id="{{ $comment->id }}">
    <div class="card-body p-3">
        <div class="d-flex align-items-start justify-content-between gap-2 mb-1.5">
            <div class="d-flex align-items-center gap-2 overflow-hidden">
                <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-inline-flex align-items-center justify-content-center flex-shrink-0 fs-8" style="width: 28px; height: 28px;">
                    {{ strtoupper(mb_substr($comment->user->name ?? 'U', 0, 1)) }}
                </div>
                <div class="overflow-hidden">
                    <div class="fw-bold text-dark fs-8 text-truncate">{{ $comment->user->name ?? 'User' }}</div>
                    <div class="fs-9 text-muted">
                        {{ $comment->created_at ? $comment->created_at->diffForHumans() : '-' }}
                        @if (!empty($comment->version_label))
                        <span class="badge bg-light text-dark border font-monospace ms-1">{{ $comment->version_label }}</span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="d-flex align-items-center gap-1.5 flex-shrink-0">
                @if ($isResolved)
                <span class="badge bg-success-subtle text-success border border-success-subtle fs-9">
                    <i class="fa-solid fa-check me-1"></i>Resolved
                </span>
                @else
                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle fs-9">Open</span>
                @endif
                <button type="button"
                    class="btn btn-xs btn-light border text-secondary d-inline-flex align-items-center justify-content-center btn-refresh-comment-item"
                    style="width: 24px; height: 24px; padding: 0;"
                    data-comment-id="{{ $comment->id }}"
                    title="Refresh komentar & balasan di box ini">
                    <i class="fa-solid fa-rotate-right fs-9"></i>
                </button>
            </div>
        </div>

        <div class="doc-comment-body fs-7 text-dark mb-2" style="white-space: pre-line;">{{ $comment->body }}</div>

        {{-- Inline Edit Form (Hidden by default) --}}
        <form class="doc-comment-edit-form d-none mb-2" data-comment-id="{{ $comment->id }}" data-root-id="{{ $comment->id }}">
            <textarea name="body" rows="2" class="form-control form-control-sm rounded-3 mb-1.5 fs-7" required>{{ $comment->body }}</textarea>
            <div class="d-flex justify-content-end gap-1">
                <button type="button" class="btn btn-xs btn-light border btn-cancel-edit-comment fs-9 px-2 py-1">Batal</button>
                <button type="submit" class="btn btn-xs btn-primary fs-9 px-2 py-1">Simpan</button>
            </div>
        </form>

        @if ($isResolved && $comment->resolvedBy)
        <div class="fs-9 text-success mb-2">
            <i class="fa-solid fa-circle-check me-1"></i>Diselesaikan oleh {{ $comment->resolvedBy->name }}
            {{ $comment->resolved_at ? '• ' . $comment->resolved_at->diffForHumans() : '' }}
        </div>
        @endif

        <div class="d-flex align-items-center mb-3 justify-content-between pt-2 border-top">
            <div class="d-flex align-items-center gap-2">
                @if (!empty($canCreate))
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-9 fw-semibold text-primary btn-toggle-reply-form" data-comment-id="{{ $comment->id }}">
                    <i class="fa-solid fa-reply me-1"></i>Balas ({{ $comment->replies->count() }})
                </button>
                @endif
                @if (!empty($canManage))
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-9 fw-semibold {{ $isResolved ? 'text-secondary' : 'text-success' }} btn-resolve-comment" data-comment-id="{{ $comment->id }}">
                    <i class="fa-solid {{ $isResolved ? 'fa-rotate-left' : 'fa-check-double' }} me-1"></i>{{ $isResolved ? 'Reopen' : 'Resolve' }}
                </button>
                @endif
            </div>

            @if ($canModify)
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-9 text-secondary btn-edit-comment" data-comment-id="{{ $comment->id }}">
                    Edit
                </button>
                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-9 text-danger btn-delete-comment" data-comment-id="{{ $comment->id }}" data-root-id="{{ $comment->id }}">
                    Hapus
                </button>
            </div>
            @endif
        </div>

        {{-- Form Reply (Hidden by default) --}}
        @if (!empty($canCreate))
        <form class="doc-comment-reply-form d-none mt-2 pt-2 border-top" data-parent-id="{{ $comment->id }}">
            <textarea name="body" rows="2" class="form-control form-control-sm rounded-3 mb-1.5 fs-7" placeholder="Tulis balasan..." required></textarea>
            <div class="d-flex justify-content-end gap-1">
                <button type="button" class="btn btn-xs btn-light border btn-cancel-reply-comment fs-9 px-2 py-1">Batal</button>
                <button type="submit" class="btn btn-xs btn-primary fs-9 px-2 py-1">Kirim Balasan</button>
            </div>
        </form>
        @endif

        {{-- Threaded Replies --}}
        @if ($comment->replies->isNotEmpty())
        <div class="mt-2.5 ps-3 border-start border-2 border-primary-subtle d-flex flex-column gap-2">
            @foreach ($comment->replies as $reply)
            @php
            $isReplyOwner = $authId > 0 && (int) $reply->user_id === $authId;
            $canModifyReply = $isReplyOwner || !empty($canManage);
            @endphp
            <div class="bg-light rounded-3 p-2.5 border doc-comment-item" data-comment-id="{{ $reply->id }}" data-root-id="{{ $comment->id }}">
                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                    <span class="fw-bold text-dark fs-8">{{ $reply->user->name ?? 'User' }}</span>
                    <span class="fs-9 text-muted">{{ $reply->created_at ? $reply->created_at->diffForHumans() : '-' }}</span>
                </div>
                <div class="doc-comment-body fs-8 text-dark mb-1" style="white-space: pre-line;">{{ $reply->body }}</div>

                <form class="doc-comment-edit-form d-none mb-1" data-comment-id="{{ $reply->id }}" data-root-id="{{ $comment->id }}">
                    <textarea name="body" rows="2" class="form-control form-control-sm rounded-3 mb-1 fs-8" required>{{ $reply->body }}</textarea>
                    <div class="d-flex justify-content-end gap-1">
                        <button type="button" class="btn btn-xs btn-light border btn-cancel-edit-comment fs-9 px-2 py-0.5">Batal</button>
                        <button type="submit" class="btn btn-xs btn-primary fs-9 px-2 py-0.5">Simpan</button>
                    </div>
                </form>

                @if ($canModifyReply)
                <div class="d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-9 text-secondary btn-edit-comment" data-comment-id="{{ $reply->id }}">Edit</button>
                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fs-9 text-danger btn-delete-comment" data-comment-id="{{ $reply->id }}" data-root-id="{{ $comment->id }}">Hapus</button>
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>