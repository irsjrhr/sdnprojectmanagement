@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">App Name</th>
                    <th>Slug</th>
                    <th>Description</th>
                    <th>Modules</th>
                    <th>Status</th>
                    <th class="pe-4 text-end" style="width: 140px;">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($apps as $app)
                    <tr>
                        <td class="ps-4 fw-bold text-dark">
                            <i class="fa-solid fa-layer-group text-primary me-2"></i>{{ $app->name }}
                        </td>
                        <td><code>{{ $app->slug }}</code></td>
                        <td class="text-secondary">{{ $app->description ?? '-' }}</td>
                        <td><span class="badge bg-primary-subtle text-primary">{{ $app->modules_count }} Modules</span></td>
                        <td>
                            @if ($app->is_active)
                                <span class="badge bg-success-subtle text-success">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end">
                            @can('master.app.update')
                            <button
                                type="button"
                                class="btn btn-sm btn-light border btn-edit-app"
                                data-id="{{ $app->id }}"
                                data-name="{{ $app->name }}"
                                data-slug="{{ $app->slug }}"
                                data-description="{{ $app->description ?? '' }}"
                                data-active="{{ $app->is_active ? 1 : 0 }}"
                                data-bs-toggle="modal"
                                data-bs-target="#editAppModal"
                                title="Edit App"
                            >
                                <i class="fa-solid fa-pen"></i>
                            </button>
                            @endcan
                            @can('master.app.delete')
                            <form method="POST" action="{{ route('master.app.destroy', $app) }}" class="d-inline form-delete-async" data-confirm="Hapus app {{ $app->name }}?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light text-danger border" title="Hapus App">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">Tidak ada data app yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($apps instanceof \Illuminate\Pagination\LengthAwarePaginator && $apps->total() > 0)
        <div class="card-footer bg-white border-top py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2 fs-8 text-muted">
            <div>Menampilkan {{ $apps->firstItem() }}–{{ $apps->lastItem() }} dari {{ $apps->total() }} app</div>
            <div>{{ $apps->links('pagination::bootstrap-5') }}</div>
        </div>
    @endif
</div>
