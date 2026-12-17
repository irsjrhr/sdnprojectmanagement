@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Urutan &amp; Tier</th>
                    <th class="text-center">Target Jam</th>
                    <th class="text-center">At Risk (Jam)</th>
                    <th class="text-center">Target Compliance</th>
                    <th class="text-center">Dipakai (Policy / Task)</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Deleted</th>
                    <th class="pe-4 text-end">Aksi</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($tiers as $tier)
                    <tr class="{{ $tier->trashed() ? 'opacity-60 bg-slate-50 dark:bg-slate-800/20' : '' }}">
                        <td class="ps-4 py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-light text-dark border font-monospace">#{{ $tier->sort_order }}</span>
                                <span class="badge {{ $tier->badge_class ?: 'bg-secondary-subtle text-secondary border' }} px-2.5 py-1 fw-bold rounded-pill">
                                    {{ $tier->name }}
                                </span>
                            </div>
                            <div class="fs-9 font-monospace text-muted mt-1">{{ $tier->code }}</div>
                        </td>
                        <td class="text-center font-monospace fw-semibold">{{ (int) $tier->default_target_hours }}h</td>
                        <td class="text-center font-monospace text-warning fw-semibold">&le; {{ (int) $tier->default_at_risk_hours }}h</td>
                        <td class="text-center font-monospace">{{ number_format((float) $tier->default_compliance_pct, 2) }}%</td>
                        <td class="text-center">
                            <span class="badge bg-light text-dark border font-monospace" title="Policy Project">{{ (int) ($tier->policies_count ?? 0) }} policy</span>
                            <span class="badge bg-light text-dark border font-monospace" title="Task">{{ (int) ($tier->tasks_count ?? 0) }} task</span>
                        </td>
                        <td class="text-center">
                            @if ($tier->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Nonaktif</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($tier->trashed())
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Deleted</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            @endif
                        </td>
                        <td class="pe-4 text-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @if ($tier->trashed())
                                    @can('master.sla-tier.restore')
                                        <form action="{{ route('master.sla-tier.restore', $tier->id) }}" method="POST"
                                              class="d-inline-flex m-0 form-sla-tier-action"
                                              data-title="Konfirmasi Restore"
                                              data-confirm-text="Ya, Pulihkan"
                                              data-confirm="Pulihkan Master SLA Tier {{ $tier->name }}?">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-light border text-success d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Restore">
                                                <i class="fa-solid fa-rotate-left"></i>
                                            </button>
                                        </form>
                                    @endcan
                                @else
                                    @can('master.sla-tier.update')
                                        <button type="button"
                                            class="btn btn-sm btn-light border btn-edit-sla-tier d-inline-flex align-items-center justify-content-center"
                                            style="width: 32px; height: 32px; padding: 0;"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editSlaTierModal"
                                            data-id="{{ $tier->id }}"
                                            data-code="{{ $tier->code }}"
                                            data-name="{{ $tier->name }}"
                                            data-target="{{ (int) $tier->default_target_hours }}"
                                            data-risk="{{ (int) $tier->default_at_risk_hours }}"
                                            data-pct="{{ (float) $tier->default_compliance_pct }}"
                                            data-color="{{ $tier->color_hex }}"
                                            data-sort="{{ (int) $tier->sort_order }}"
                                            data-badge="{{ $tier->badge_class }}"
                                            data-active="{{ $tier->is_active ? 1 : 0 }}"
                                            title="Edit">
                                            <i class="fa-solid fa-pen"></i>
                                        </button>
                                    @endcan
                                    @can('master.sla-tier.delete')
                                        <form action="{{ route('master.sla-tier.destroy', $tier->id) }}" method="POST"
                                              class="d-inline-flex m-0 form-sla-tier-action"
                                              data-title="Konfirmasi Hapus"
                                              data-confirm-text="Ya, Hapus"
                                              data-confirm="Hapus Master SLA Tier {{ $tier->name }}?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-light border text-danger d-inline-flex align-items-center justify-content-center" style="width: 32px; height: 32px; padding: 0;" title="Hapus">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-5 text-muted">Belum ada data Master SLA Tier.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($tiers instanceof \Illuminate\Pagination\AbstractPaginator && $tiers->hasPages())
        <div class="card-footer bg-white border-top p-3 d-flex justify-content-between align-items-center">
            <div class="fs-8 text-muted">
                Menampilkan {{ $tiers->firstItem() }}–{{ $tiers->lastItem() }} dari {{ $tiers->total() }} data
            </div>
            <div>{{ $tiers->links() }}</div>
        </div>
    @endif
</div>
