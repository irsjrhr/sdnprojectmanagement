@if (!empty($dbError))
    <div class="alert alert-danger rounded-4 border-0 shadow-sm fs-7 mb-3">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>{{ $dbError }}
    </div>
@endif

<div class="row g-4">
    @forelse ($members as $member)
        @php
            $user = $member->user;
            $mInitials = collect(explode(' ', $user->name ?? 'U'))->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
            $statusDot = match ($member->availability_status) {
                'busy' => 'bg-warning',
                'offline' => 'bg-secondary',
                default => 'bg-success',
            };
            $statusLabel = match ($member->availability_status) {
                'busy' => 'Busy',
                'offline' => 'Offline',
                default => 'Online',
            };
            $activeTasks = (int) ($member->active_tasks_count ?? 0);
        @endphp
        <div class="col-12 col-md-6 col-lg-3">
            <div class="card shadow-sm border rounded-4 text-center p-4 bg-white h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="mb-3 position-relative d-inline-block mx-auto">
                        <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center shadow-sm mx-auto" style="width: 68px; height: 68px; font-size: 1.25rem;">
                            {{ $mInitials }}
                        </div>
                        <span class="position-absolute bottom-0 end-0 {{ $statusDot }} border border-white rounded-circle p-1.5" title="{{ $statusLabel }}"></span>
                    </div>
                    <h5 class="fs-6 fw-bold mb-1 text-dark">{{ $user->name ?? '-' }}</h5>
                    <p class="text-primary fs-8 fw-semibold mb-1">{{ $member->project_role }}</p>
                    <p class="text-muted fs-8 mb-2 text-truncate">{{ $user->email ?? '-' }}</p>
                    <div class="mb-3">
                        <span class="badge bg-light text-dark border fs-9">{{ $activeTasks }} Active Tasks</span>
                    </div>
                </div>

                <div class="d-flex justify-content-center gap-2 pt-2 border-top">
                    <a href="{{ route('workspace.messages') }}" class="btn btn-light btn-sm rounded-circle border" title="Kirim Pesan">
                        <i class="fa-regular fa-comment-dots"></i>
                    </a>
                @canPermissionInProject('teams.manage', $member->project_id)
                    <button type="button"
                        class="btn btn-light btn-sm rounded-circle border text-primary btn-edit-kanban-team"
                        title="Edit Member"
                        data-bs-toggle="modal"
                        data-bs-target="#editKanbanTeamModal"
                        data-id="{{ $member->id }}"
                        data-project-id="{{ $member->project_id }}"
                        data-user-id="{{ $member->user_id }}"
                        data-project-role="{{ $member->project_role }}"
                        data-status="{{ $member->availability_status }}">
                        <i class="fa-solid fa-pen"></i>
                    </button>
                    <form action="{{ route('workspace.teams.destroy', $member->id) }}" method="POST" class="d-inline form-delete-kanban-team-async" data-confirm="Hapus {{ $user->name ?? 'member' }} dari proyek ini?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-light btn-sm rounded-circle border text-danger" title="Hapus Member">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </form>
                @endcanPermissionInProject
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card shadow-sm border rounded-4 p-5 text-center text-muted bg-white">
                <i class="fa-solid fa-users-slash fs-2 mb-2 d-block opacity-50"></i>
                Belum ada anggota tim yang di-assign ke proyek ini. Klik <strong>Add Team Member</strong> untuk menambahkan.
            </div>
        </div>
    @endforelse
</div>
