@if (!empty($dbError))
    <div class="alert alert-danger fs-7 rounded-3 mb-3">{{ $dbError }}</div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="fs-8 text-uppercase text-muted">
                    <th class="ps-4">Kode</th>
                    <th>Judul Task</th>
                    <th>Proyek</th>
                    <th>Status</th>
                    <th>Prioritas</th>
                    <th>Assignee</th>
                    <th class="pe-4">Due Date</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($tasks as $task)
                    <tr>
                        <td class="ps-4"><code>{{ $task->task_code }}</code></td>
                        <td class="fw-semibold text-dark">{{ $task->title }}</td>
                        <td><span class="badge bg-light text-dark border">{{ $task->project->title ?? '-' }}</span></td>
                        <td>
                            <span class="badge bg-{{ $task->status === 'completed' ? 'success' : ($task->status === 'review' ? 'warning' : ($task->status === 'in-progress' ? 'primary' : 'secondary')) }}-subtle text-{{ $task->status === 'completed' ? 'success' : ($task->status === 'review' ? 'warning' : ($task->status === 'in-progress' ? 'primary' : 'secondary')) }}">
                                {{ $task->status }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-{{ $task->priority === 'Urgent' ? 'danger' : ($task->priority === 'High' ? 'warning' : 'info') }}-subtle text-{{ $task->priority === 'Urgent' ? 'danger' : ($task->priority === 'High' ? 'warning' : 'info') }}">
                                {{ $task->priority }}
                            </span>
                        </td>
                        <td class="text-secondary">{{ $task->assignee->name ?? '-' }}</td>
                        <td class="pe-4 text-secondary">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">Tidak ada task yang sesuai filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
