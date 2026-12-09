@extends('layouts.app')

@php
    $pageTitle = 'Whiteboard & Sketching Studio';
    $currentPage = 'board';
    $currentModule = 'workspace';
@endphp

@push('styles')
    <link rel="stylesheet" href="{{ asset('assets/css/board.css') }}">
@endpush

@section('content')
<section class="p-4 bg-white border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="d-flex align-items-center gap-3">
        <div class="p-3 bg-primary-subtle text-primary rounded-3 d-flex align-items-center justify-content-center shadow-xs" style="width: 52px; height: 52px;">
            <i class="fa-solid fa-chalkboard-user fs-3"></i>
        </div>
        <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="h4 fw-extrabold text-dark mb-0">Whiteboard &amp; Sketching Studio</h1>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle fs-8 px-2 py-0.5 rounded-2 fw-semibold">
                    <i class="fa-solid fa-database me-1"></i> Synced to DB
                </span>
            </div>
            <p class="text-muted fs-8 mb-0 mt-0.5">
                Papan coret digital kolaboratif untuk arsitektur, diagram, wireframe UI, dan relasi ke proyek/task.
            </p>
        </div>
    </div>

    <div class="d-flex align-items-center gap-2 flex-wrap">
        <form id="boardFilterForm" class="d-flex align-items-center gap-1.5">
            <input type="text" class="form-control form-control-sm fs-7" id="filterBoardSearch" placeholder="Cari board..." style="width: 190px;">
            <button type="submit" class="btn btn-outline-primary btn-sm fs-7 fw-semibold">
                <i class="fa-solid fa-magnifying-glass"></i> Cari
            </button>
        </form>
        <button type="button" class="btn btn-primary btn-sm px-3.5 py-2 fw-semibold rounded-3 d-flex align-items-center gap-1.5 shadow-sm" data-bs-toggle="modal" data-bs-target="#newBoardModal">
            <i class="fa-solid fa-plus"></i>
            <span>Board Baru</span>
        </button>
    </div>
</section>

<div class="p-4 bg-light-subtle flex-grow-1">
    <!-- Active Interactive Canvas -->
    <div class="board-container embedded-mode mb-4 d-none" id="activeBoardStudioCard">
        <div class="board-header-bar">
            <div class="board-header-info">
                <div class="board-header-icon"><i class="fa-solid fa-chalkboard"></i></div>
                <span class="fw-bold text-dark fs-7" id="activeBoardTitle">Whiteboard</span>
            </div>
            <div class="board-header-controls">
                <button type="button" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold" id="btnSaveActiveBoardCanvas">
                    <i class="fa-solid fa-floppy-disk me-1"></i> Simpan Kanvas ke DB
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" id="btnCloseActiveBoard">Tutup</button>
            </div>
        </div>
        <div class="board-canvas-wrapper bg-grid-dots" id="studioCanvasWrapper" style="min-height: 420px;">
            <canvas id="studioCanvasElement" style="width: 100%; height: 420px; display: block; cursor: crosshair;"></canvas>
            <div class="board-floating-toolbar">
                <button type="button" class="board-tool-btn active" data-tool="pen" title="Pen"><i class="fa-solid fa-pen"></i></button>
                <button type="button" class="board-tool-btn" data-tool="eraser" title="Eraser"><i class="fa-solid fa-eraser"></i></button>
                <div class="board-tool-divider"></div>
                <button type="button" class="color-swatch-btn active" data-color="#4f46e5" style="background-color: #4f46e5;"></button>
                <button type="button" class="color-swatch-btn" data-color="#059669" style="background-color: #059669;"></button>
                <button type="button" class="color-swatch-btn" data-color="#dc2626" style="background-color: #dc2626;"></button>
                <button type="button" class="color-swatch-btn" data-color="#0f172a" style="background-color: #0f172a;"></button>
                <div class="board-tool-divider"></div>
                <button type="button" class="board-tool-btn text-danger" id="btnClearStudioCanvas" title="Clear"><i class="fa-regular fa-trash-can"></i></button>
            </div>
        </div>
    </div>

    <!-- Async Saved Boards Grid -->
    <div id="asyncBoardsContainer"></div>
</div>

<!-- New Board Modal -->
<div class="modal fade" id="newBoardModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg p-2">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold">Buat Whiteboard Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="addBoardForm" action="{{ route('workspace.board.store') }}" method="POST">
                @csrf
                <div class="modal-body d-flex flex-column gap-3">
                    <div>
                        <label class="form-label fs-7 fw-semibold">Nama Whiteboard <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control fs-7" placeholder="e.g. Microservices Architecture Flow" required>
                    </div>
                    <div>
                        <label class="form-label fs-7 fw-semibold">Deskripsi</label>
                        <textarea name="description" class="form-control fs-7" rows="2"></textarea>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Pola Kanvas</label>
                            <select name="bg_pattern" class="form-select fs-7">
                                <option value="bg-grid-dots">Dot Grid (Light)</option>
                                <option value="bg-grid-lines">Line Grid (Light)</option>
                                <option value="bg-darkboard">Dark Dot Grid</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fs-7 fw-semibold">Tautkan ke Proyek</label>
                            <select name="project_id" class="form-select fs-7">
                                <option value="">-- Opsional --</option>
                                @foreach ($projects as $prj)
                                    <option value="{{ $prj->id }}">{{ $prj->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fs-7" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fs-7 px-4 fw-semibold">Simpan Board</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(function () {
    const asyncUrl = "{{ route('workspace.board.async') }}";
    let activeBoardId = null;
    let activeBoardName = '';
    let activeBoardPattern = 'bg-grid-dots';
    let strokes = [];
    let drawing = false;
    let tool = 'pen';
    let color = '#4f46e5';

    function loadBoardsAsync(pageUrl) {
        AppApi.loadHtml(
            pageUrl || asyncUrl,
            pageUrl ? {} : { search: $('#filterBoardSearch').val() || '' },
            '#asyncBoardsContainer'
        );
    }

    $('#boardFilterForm').on('submit', function (e) {
        e.preventDefault();
        loadBoardsAsync();
    });

    $(document).on('click', '#asyncBoardsContainer .pagination a', function (e) {
        e.preventDefault();
        const href = $(this).attr('href');
        if (href) loadBoardsAsync(href);
    });

    const canvas = document.getElementById('studioCanvasElement');
    const ctx = canvas ? canvas.getContext('2d') : null;

    function redrawStrokes() {
        if (!ctx || !canvas) return;
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        strokes.forEach(s => {
            if (!Array.isArray(s.points) || s.points.length < 2) return;
            ctx.beginPath();
            ctx.lineWidth = s.width || 3;
            ctx.lineCap = 'round';
            ctx.strokeStyle = s.color || '#4f46e5';
            ctx.moveTo(s.points[0].x, s.points[0].y);
            for (let i = 1; i < s.points.length; i++) {
                ctx.lineTo(s.points[i].x, s.points[i].y);
            }
            ctx.stroke();
        });
    }

    if (canvas && ctx) {
        const getPos = (e) => {
            const rect = canvas.getBoundingClientRect();
            return { x: (e.clientX - rect.left) * (canvas.width / rect.width), y: (e.clientY - rect.top) * (canvas.height / rect.height) };
        };
        canvas.addEventListener('mousedown', (e) => {
            drawing = true;
            const p = getPos(e);
            strokes.push({ color: tool === 'eraser' ? '#ffffff' : color, width: tool === 'eraser' ? 18 : 3, points: [p] });
        });
        canvas.addEventListener('mousemove', (e) => {
            if (!drawing) return;
            const p = getPos(e);
            strokes[strokes.length - 1].points.push(p);
            redrawStrokes();
        });
        window.addEventListener('mouseup', () => { drawing = false; });
    }

    $(document).on('click', '.btn-open-board-canvas', function () {
        const btn = $(this);
        activeBoardId = btn.data('id');
        activeBoardName = btn.data('name');
        activeBoardPattern = btn.data('pattern') || 'bg-grid-dots';
        strokes = Array.isArray(btn.data('drawings')) ? btn.data('drawings') : [];

        $('#activeBoardTitle').text(activeBoardName);
        $('#studioCanvasWrapper').removeClass('bg-grid-dots bg-grid-lines bg-darkboard').addClass(activeBoardPattern);
        $('#activeBoardStudioCard').removeClass('d-none');

        if (canvas) {
            canvas.width = canvas.offsetWidth || 960;
            canvas.height = 420;
            redrawStrokes();
        }
        document.getElementById('activeBoardStudioCard')?.scrollIntoView({ behavior: 'smooth' });
    });

    $('#btnCloseActiveBoard').on('click', () => $('#activeBoardStudioCard').addClass('d-none'));
    $('#btnClearStudioCanvas').on('click', () => { strokes = []; redrawStrokes(); });

    $('#activeBoardStudioCard').on('click', '.board-tool-btn[data-tool]', function () {
        $('#activeBoardStudioCard .board-tool-btn[data-tool]').removeClass('active');
        $(this).addClass('active');
        tool = $(this).data('tool');
    });

    $('#activeBoardStudioCard').on('click', '.color-swatch-btn', function () {
        $('#activeBoardStudioCard .color-swatch-btn').removeClass('active');
        $(this).addClass('active');
        color = $(this).data('color');
        tool = 'pen';
    });

    $('#btnSaveActiveBoardCanvas').on('click', function () {
        if (!activeBoardId) return;
        AppApi.put("{{ url('workspace/api-data/board') }}/" + activeBoardId, {
            name: activeBoardName,
            bg_pattern: activeBoardPattern,
            drawings_json: strokes
        }, {
            button: $(this),
            onSuccess: function () { loadBoardsAsync(); }
        });
    });

    AppApi.bindCrud({
        addForm: '#addBoardForm',
        onReload: function () { loadBoardsAsync(); }
    });

    loadBoardsAsync();
});
</script>
@endpush
