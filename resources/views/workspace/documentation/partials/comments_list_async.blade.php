@if (!empty($dbError))
    <div class="alert alert-danger rounded-3 border-0 shadow-xs fs-8 mb-0">
        <i class="fa-solid fa-triangle-exclamation me-1.5"></i>{{ $dbError }}
    </div>
@endif

@if (empty($tableReady))
    <div class="alert alert-warning rounded-3 border-0 shadow-xs fs-8 mb-0">
        <i class="fa-solid fa-database me-1.5"></i>
        Tabel <code>workspace_document_comments</code> belum tersedia di database. Jalankan DDL <code>database/sql/db_sdnprojectmanagement_document_comments_ddl.sql</code> terlebih dahulu.
    </div>
@else
    <div class="d-flex align-items-center justify-content-between fs-8 text-muted px-1">
        <span>
            <strong class="text-dark" id="docCommentsTotalSummary">{{ $counts['total'] ?? 0 }}</strong> total komentar
            (<span class="text-warning-emphasis fw-semibold">{{ $counts['open'] ?? 0 }} Open</span>,
            <span class="text-success fw-semibold">{{ $counts['resolved'] ?? 0 }} Resolved</span>)
        </span>
    </div>

    @forelse ($comments as $comment)
        @include('workspace.documentation.partials.comment_item_async', [
            'comment' => $comment,
            'canCreate' => $canCreate ?? false,
            'canManage' => $canManage ?? false,
        ])
    @empty
        <div class="text-center py-4 text-muted fs-8 bg-white rounded-3 border">
            <i class="fa-regular fa-comment-dots fa-lg mb-2 opacity-50 d-block"></i>
            Belum ada komentar pada dokumen ini. Jadilah yang pertama memberikan catatan review.
        </div>
    @endforelse
@endif
