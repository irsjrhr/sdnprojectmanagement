<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceProject;
use App\Models\WorkspaceSlaPolicy;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;

class SlaService extends BaseBusinessService
{
    /**
     * Mengambil daftar proyek untuk filter dan form konfigurasi kebijakan SLA.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter SLA dimuat.', [
            'projects' => WorkspaceProject::orderBy('title')->get(['id', 'code', 'title']),
        ]);
    }

    /**
     * Menghitung metrik kepatuhan SLA, matriks prioritas, dan watchlist task secara real-time.
     */
    public function get_data(): array
    {
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $priority = trim((string) $this->getPayloadValue('priority', ''));
        $slaState = trim((string) $this->getPayloadValue('sla_state', ''));
        $search = trim((string) $this->getPayloadValue('search', ''));

        $policies = WorkspaceSlaPolicy::with('project')
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->orderByDesc('id')
            ->get();

        $defaults = [
            'Urgent' => ['target_hours' => 24, 'at_risk_threshold_hours' => 6, 'target_compliance_pct' => 98.0],
            'High' => ['target_hours' => 72, 'at_risk_threshold_hours' => 16, 'target_compliance_pct' => 95.0],
            'Medium' => ['target_hours' => 168, 'at_risk_threshold_hours' => 24, 'target_compliance_pct' => 90.0],
            'Normal' => ['target_hours' => 336, 'at_risk_threshold_hours' => 48, 'target_compliance_pct' => 85.0],
        ];

        $tasksQuery = WorkspaceTask::with(['project', 'assignee'])
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->orderBy('due_date');

        $allTasks = $tasksQuery->get();
        $now = now();

        $evaluated = $allTasks->map(function (WorkspaceTask $task) use ($policies, $defaults, $now) {
            $prio = $task->priority ?: 'Normal';
            $policy = $policies->first(fn ($p) => (int) $p->project_id === (int) $task->project_id && $p->priority === $prio)
                ?? $policies->first(fn ($p) => $p->priority === $prio);

            $targetHours = $policy ? (int) $policy->target_hours : ($defaults[$prio]['target_hours'] ?? 168);
            $atRiskHours = $policy ? (int) $policy->at_risk_threshold_hours : ($defaults[$prio]['at_risk_threshold_hours'] ?? 24);

            $hoursLeft = null;
            $state = 'on_track';

            if ($task->status === 'completed') {
                $state = 'met';
            } elseif ($task->due_date) {
                $deadline = $task->due_date->copy()->endOfDay();
                $hoursLeft = (int) round($now->diffInMinutes($deadline, false) / 60);
                if ($hoursLeft < 0) {
                    $state = 'breached';
                } elseif ($hoursLeft <= $atRiskHours) {
                    $state = 'at_risk';
                }
            }

            $task->setAttribute('sla_target_hours', $targetHours);
            $task->setAttribute('sla_at_risk_hours', $atRiskHours);
            $task->setAttribute('sla_hours_left', $hoursLeft);
            $task->setAttribute('sla_state', $state);

            return $task;
        });

        $totalTasks = $evaluated->count();
        $breachedCount = $evaluated->where('sla_state', 'breached')->count();
        $atRiskCount = $evaluated->where('sla_state', 'at_risk')->count();
        $metCount = $evaluated->where('sla_state', 'met')->count();
        $onTrackCount = $evaluated->where('sla_state', 'on_track')->count();
        $compliantCount = max(0, $totalTasks - $breachedCount);
        $compliancePct = $totalTasks > 0 ? round(($compliantCount / $totalTasks) * 100, 1) : 100.0;

        $completedTasks = $evaluated->where('status', 'completed');
        $avgHours = $completedTasks->count() > 0
            ? round((float) $completedTasks->avg('estimate_hours'), 1)
            : round((float) ($evaluated->avg('estimate_hours') ?: 0), 1);
        $avgMttrDays = round($avgHours / 8, 1);

        $tierMatrix = [];
        foreach (['Urgent', 'High', 'Medium', 'Normal'] as $tier) {
            $tierTasks = $evaluated->where('priority', $tier);
            $tierTotal = $tierTasks->count();
            $tierBreached = $tierTasks->where('sla_state', 'breached')->count();
            $tierPolicy = $policies->first(fn ($p) => $p->priority === $tier);
            $tierMatrix[] = [
                'priority' => $tier,
                'target_hours' => $tierPolicy ? (int) $tierPolicy->target_hours : $defaults[$tier]['target_hours'],
                'at_risk_threshold_hours' => $tierPolicy ? (int) $tierPolicy->at_risk_threshold_hours : $defaults[$tier]['at_risk_threshold_hours'],
                'target_compliance_pct' => $tierPolicy ? (float) $tierPolicy->target_compliance_pct : $defaults[$tier]['target_compliance_pct'],
                'total_tasks' => $tierTotal,
                'breached_tasks' => $tierBreached,
                'compliance_pct' => $tierTotal > 0 ? round((($tierTotal - $tierBreached) / $tierTotal) * 100, 1) : 100.0,
            ];
        }

        $filteredTasks = $evaluated->filter(function (WorkspaceTask $task) use ($priority, $slaState, $search) {
            if ($priority !== '' && $priority !== 'all' && $task->priority !== $priority) {
                return false;
            }
            if ($slaState !== '' && $slaState !== 'all' && $task->sla_state !== $slaState) {
                return false;
            }
            if ($search !== '') {
                $needle = mb_strtolower($search);
                $haystack = mb_strtolower(($task->task_code ?? '') . ' ' . ($task->title ?? '') . ' ' . ($task->project->title ?? ''));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            return true;
        })->values();

        return ResponseContract::success_ok('Data SLA dimuat.', [
            'policies' => $policies,
            'tasks' => $filteredTasks,
            'tierMatrix' => $tierMatrix,
            'metrics' => [
                'totalTasks' => $totalTasks,
                'compliantCount' => $compliantCount,
                'compliancePct' => $compliancePct,
                'breachedCount' => $breachedCount,
                'atRiskCount' => $atRiskCount,
                'metCount' => $metCount,
                'onTrackCount' => $onTrackCount,
                'avgMttrDays' => $avgMttrDays,
            ],
        ]);
    }

    /**
     * Menyimpan kebijakan SLA baru untuk proyek dan prioritas tertentu.
     */
    public function store(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id');
        $priority = (string) $this->getPayloadValue('priority');

        $exists = WorkspaceSlaPolicy::where('project_id', $projectId)
            ->where('priority', $priority)
            ->exists();

        if ($exists) {
            return ResponseContract::bad_request("Kebijakan SLA untuk prioritas '{$priority}' pada proyek ini sudah ada.");
        }

        $policy = WorkspaceSlaPolicy::create([
            'project_id' => $projectId,
            'priority' => $priority,
            'target_hours' => (int) $this->getPayloadValue('target_hours', 24),
            'at_risk_threshold_hours' => (int) $this->getPayloadValue('at_risk_threshold_hours', 6),
            'target_compliance_pct' => (float) $this->getPayloadValue('target_compliance_pct', 95.0),
        ]);

        return ResponseContract::created("Kebijakan SLA '{$priority}' berhasil disimpan.", $policy);
    }

    /**
     * Memperbarui target jam dan threshold kebijakan SLA.
     */
    public function update(): array
    {
        $policy = WorkspaceSlaPolicy::find((int) $this->getPayloadValue('policy_id'));

        if (! $policy) {
            return ResponseContract::not_found('Kebijakan SLA tidak ditemukan.');
        }

        $policy->update([
            'project_id' => (int) $this->getPayloadValue('project_id', $policy->project_id),
            'priority' => (string) $this->getPayloadValue('priority', $policy->priority),
            'target_hours' => (int) $this->getPayloadValue('target_hours', $policy->target_hours),
            'at_risk_threshold_hours' => (int) $this->getPayloadValue('at_risk_threshold_hours', $policy->at_risk_threshold_hours),
            'target_compliance_pct' => (float) $this->getPayloadValue('target_compliance_pct', $policy->target_compliance_pct),
        ]);

        return ResponseContract::success_ok("Kebijakan SLA '{$policy->priority}' berhasil diperbarui.", $policy);
    }

    /**
     * Menghapus kebijakan SLA dari database.
     */
    public function destroy(): array
    {
        $policy = WorkspaceSlaPolicy::find((int) $this->getPayloadValue('policy_id'));

        if (! $policy) {
            return ResponseContract::not_found('Kebijakan SLA tidak ditemukan.');
        }

        $policy->delete();

        return ResponseContract::success_ok('Kebijakan SLA berhasil dihapus.');
    }
}
