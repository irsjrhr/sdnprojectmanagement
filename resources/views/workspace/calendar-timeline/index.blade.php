@extends('layouts.app')

@php
    $pageTitle = 'Calendar & Timeline - Workspace - Syncboard';
    $currentPage = 'calendar-timeline';
    $currentModule = 'workspace';
@endphp

@section('content')
<section class="project-header p-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div class="project-title-area d-flex align-items-center gap-3">
        <div class="project-icon-badge rounded-3 d-flex align-items-center justify-content-center text-white bg-success">
            <i class="fa-regular fa-calendar-days fs-4"></i>
        </div>
        <div>
            <h1 class="project-title h3 fw-extrabold mb-0">Calendar &amp; Timeline</h1>
            <span class="text-muted fs-7">Jadwal target proyek dan deadline task berbasis database</span>
        </div>
    </div>

    <div class="d-flex gap-2">
        <a href="{{ route('workspace.kanban-project') }}" class="btn btn-light border fs-7 fw-semibold">
            <i class="fa-solid fa-table-columns me-1"></i> Kanban Project
        </a>
        <a href="{{ route('workspace.kanban-task') }}" class="btn btn-primary fs-7 fw-semibold">
            <i class="fa-solid fa-list-check me-1"></i> Kanban Task
        </a>
    </div>
</section>

<div class="view-wrapper flex-grow-1 p-4">
    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="card shadow-sm border rounded-4 overflow-hidden bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0">Timeline Proyek</h6>
                    <span class="text-muted fs-8">Rentang tanggal mulai sampai target selesai proyek</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 fs-7">
                        <thead class="table-light">
                            <tr class="fs-8 text-uppercase text-muted">
                                <th class="ps-4">Proyek</th>
                                <th>Mulai</th>
                                <th>Target</th>
                                <th class="pe-4">Progress</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($projects as $prj)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark">{{ $prj->title }}</div>
                                        <div class="text-muted fs-8">{{ $prj->lead->name ?? '-' }}</div>
                                    </td>
                                    <td>{{ $prj->start_date?->format('d M Y') ?? '-' }}</td>
                                    <td>{{ $prj->due_date?->format('d M Y') ?? '-' }}</td>
                                    <td class="pe-4">
                                        <span class="badge bg-primary-subtle text-primary">{{ $prj->progress }}%</span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada jadwal proyek di database.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card shadow-sm border rounded-4 overflow-hidden bg-white h-100">
                <div class="card-header bg-white border-bottom py-3 px-4">
                    <h6 class="fw-bold mb-0">Deadline Task Mendatang</h6>
                    <span class="text-muted fs-8">Daftar tugas berdasarkan due date terdekat</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 fs-7">
                        <thead class="table-light">
                            <tr class="fs-8 text-uppercase text-muted">
                                <th class="ps-4">Task</th>
                                <th>Proyek</th>
                                <th>Status</th>
                                <th class="pe-4">Due Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tasks as $task)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-dark">{{ $task->title }}</div>
                                        <div class="text-muted fs-8"><code>{{ $task->task_code }}</code> &bull; {{ $task->assignee->name ?? '-' }}</div>
                                    </td>
                                    <td>{{ $task->project->title ?? '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $task->status }}</span></td>
                                    <td class="pe-4 fw-semibold">{{ $task->due_date?->format('d M Y') ?? '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Belum ada due date task di database.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
