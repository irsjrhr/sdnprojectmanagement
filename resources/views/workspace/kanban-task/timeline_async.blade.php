<div class="card shadow-sm border rounded-4 p-4 bg-white">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-light border" id="calPrevMonth" title="Bulan Sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <h5 class="fw-extrabold mb-0 px-2" id="calMonthLabel">-</h5>
            <button type="button" class="btn btn-sm btn-light border" id="calNextMonth" title="Bulan Berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary ms-1 fs-8" id="calTodayBtn">Today</button>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="d-flex align-items-center gap-2 fs-8">
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">To Do</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle">In Progress</span>
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Review</span>
                <span class="badge bg-success-subtle text-success border border-success-subtle">Completed</span>
            </div>
            <ul class="nav nav-pills bg-light p-1 rounded-3 calendar-subtabs fs-8 fw-semibold" role="tablist">
                <li class="nav-item">
                    <button type="button" class="nav-link active px-3 py-1.5" id="btnModeCalendar">
                        <i class="fa-regular fa-calendar me-1"></i> Calendar Grid
                    </button>
                </li>
                <li class="nav-item">
                    <button type="button" class="nav-link px-3 py-1.5" id="btnModeGantt">
                        <i class="fa-solid fa-bars-staggered me-1"></i> Gantt Timeline
                    </button>
                </li>
            </ul>
        </div>
    </div>

    <div class="text-muted fs-8 mb-3">
        <i class="fa-solid fa-circle-info text-primary me-1"></i>
        <strong>Schedule Manager</strong> &mdash; Klik pada task mana pun untuk melihat atau mengubah jadwal <em>due date</em>-nya.
    </div>

    <div id="calGridWrapper">
        <div class="mb-2 text-center fw-bold fs-8 text-uppercase text-muted" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;">
            <div>Sun</div>
            <div>Mon</div>
            <div>Tue</div>
            <div>Wed</div>
            <div>Thu</div>
            <div>Fri</div>
            <div>Sat</div>
        </div>
        <div id="calGridDays" style="display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 8px;"></div>
    </div>

    <div id="ganttTimelineWrapper" class="d-none">
        <div class="border rounded-4 overflow-hidden bg-white">
            <div class="gantt-grid-header">
                <div>Task &amp; Assignee</div>
                <div class="text-center">W1 (1-7)</div>
                <div class="text-center">W2 (8-14)</div>
                <div class="text-center">W3 (15-21)</div>
                <div class="text-center">W4 (22-31)</div>
                <div class="text-end">Status &amp; Due</div>
            </div>
            <div id="ganttTimelineRows" class="p-3 d-flex flex-column gap-2"></div>
        </div>
    </div>
</div>
