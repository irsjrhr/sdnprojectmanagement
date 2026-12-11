@if (! $project)
    <div class="alert alert-warning rounded-4 mb-0">Proyek tidak ditemukan.</div>
@else
    <div class="card shadow-sm border rounded-4 p-4 bg-white">
        <h6 class="fw-bold mb-2">Project Overview — {{ $project->title }}</h6>
        <p class="text-secondary fs-7 mb-2">{{ $project->description ?? 'Belum ada deskripsi proyek.' }}</p>
        <div class="d-flex flex-wrap gap-3 fs-8 text-muted">
            <span><strong>Kode:</strong> {{ $project->code }}</span>
            <span><strong>Kategori:</strong> {{ $project->category ?? '-' }}</span>
            <span><strong>Status:</strong> {{ $project->status }}</span>
            <span><strong>Progress:</strong> {{ $project->progress }}%</span>
        </div>
    </div>
@endif
