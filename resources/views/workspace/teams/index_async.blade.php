@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

<div class="card shadow-sm border rounded-4 overflow-hidden bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light fs-8 text-uppercase text-muted fw-bold">
                <tr>
                    <th class="ps-4">Member Name</th>
                    <th>Email / Contact</th>
                    <th>Project Role</th>
                    <th>Assigned Project</th>
                    <th>Active Tasks</th>
                    <th>Availability</th>
                    <th class="pe-4 text-end">Action</th>
                </tr>
            </thead>
            <tbody class="fs-7">
                @forelse ($members as $member)
                    @php
                        $user = $member->user;
                        $project = $member->project;
                        $initials = collect(explode(' ', $user->name ?? 'U'))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
                        $statusBadge = match ($member->availability_status) {
                            'online' => ['bg-success bg-opacity-10 text-success border-success', 'Active / Online', 'online'],
                            'busy' => ['bg-warning bg-opacity-10 text-warning-emphasis border-warning', 'Busy / In Sprint', 'busy'],
                            default => ['bg-secondary bg-opacity-10 text-secondary border-secondary', 'Offline', 'offline'],
                        };
                        $pct = (int) ($member->completion_pct ?? 0);
                        $barColor = $pct >= 75 ? 'bg-success' : ($pct >= 40 ? 'bg-primary' : 'bg-warning');
                        $systemRole = $user?->roles?->first()?->name ?? 'Member';
                    @endphp
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="user-avatar-wrap position-relative">
                                    <div class="avatar-md rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                        {{ $initials }}
                                    </div>
                                    <span class="status-indicator {{ $statusBadge[2] }}"></span>
                                </div>
                                <div>
                                    <span class="fw-bold text-dark d-block">{{ $user->name ?? '-' }}</span>
                                    <span class="text-muted fs-8">{{ ucfirst($systemRole) }}</span>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="text-secondary d-block">{{ $user->email ?? '-' }}</span>
                            <span class="text-muted fs-8">ID #{{ $user->id ?? '-' }}</span>
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary fw-semibold">{{ $member->project_role }}</span>
                        </td>
                        <td>
                            @if ($project)
                                <a href="{{ route('workspace.kanban-task', ['project_id' => $project->id]) }}" class="badge bg-light text-dark border text-decoration-none">
                                    <i class="fa-solid fa-folder-open text-primary me-1"></i>{{ $project->title }}
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-bold text-dark">{{ (int) ($member->active_tasks_count ?? 0) }} Active</span>
                                <div class="progress flex-grow-1" style="height: 6px; width: 64px;" title="{{ $pct }}% tasks completed">
                                    <div class="progress-bar {{ $barColor }}" style="width: {{ $pct }}%;"></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $statusBadge[0] }} border px-2 py-1">{{ $statusBadge[1] }}</span>
                        </td>
                        <td class="pe-4 text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button"
                                    class="btn btn-light border btn-edit-member"
                                    title="Edit Member"
                                    data-bs-toggle="modal"
                                    data-bs-target="#editMemberModal"
                                    data-id="{{ $member->id }}"
                                    data-project-id="{{ $member->project_id }}"
                                    data-user-id="{{ $member->user_id }}"
                                    data-project-role="{{ $member->project_role }}"
                                    data-status="{{ $member->availability_status }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form action="{{ route('workspace.teams.destroy', $member->id) }}" method="POST" class="d-inline form-delete-async" data-confirm="Hapus anggota ini dari proyek?">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-light text-danger border" title="Remove Member">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="fa-solid fa-users-slash fs-2 mb-2 d-block opacity-50"></i>
                            Belum ada anggota tim terdaftar pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($members instanceof \Illuminate\Pagination\AbstractPaginator && $members->hasPages())
        <div class="card-footer bg-white border-top py-3 px-4">
            {{ $members->links('pagination::bootstrap-5') }}
        </div>
    @endif
</div>
