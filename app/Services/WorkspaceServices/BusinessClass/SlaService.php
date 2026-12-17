<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceProject;
use App\Models\WorkspaceSlaPolicy;
use App\Models\WorkspaceSlaTier;
use App\Models\WorkspaceTask;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class SlaService extends BaseBusinessService
{
    /**
     * Mengambil daftar proyek dan Master SLA Tier untuk filter serta form kebijakan SLA.
     */
    public function get_filters(): array
    {
        return ResponseContract::success_ok('Filter SLA dimuat.', [
            'projects' => WorkspaceProject::orderBy('title')->get(['id', 'code', 'title']),
            'tiers' => $this->getActiveTiers(),
        ]);
    }

    /**
     * Menghitung metrik kepatuhan SLA, matriks prioritas berbasis Master SLA Tier, dan watchlist task.
     */
    public function get_data(): array
    {
        $projectId = trim((string) $this->getPayloadValue('project_id', ''));
        $priority = trim((string) $this->getPayloadValue('priority', ''));
        $slaState = trim((string) $this->getPayloadValue('sla_state', ''));
        $search = trim((string) $this->getPayloadValue('search', ''));

        $tiers = $this->getActiveTiers();
        $hasTierTable = Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_sla_tiers');
        $hasSoftDelete = Schema::connection('db_sdnprojectmanagement')->hasColumn('workspace_project_sla_tier', 'deleted_at');

        $policyQuery = $hasSoftDelete
            ? WorkspaceSlaPolicy::withTrashed()
            : WorkspaceSlaPolicy::query();

        $policies = $policyQuery
            ->with($hasTierTable ? ['project', 'slaTier'] : ['project'])
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->orderByDesc('id')
            ->get();

        $activePolicies = $policies->filter(function (WorkspaceSlaPolicy $p) use ($hasSoftDelete) {
            $notTrashed = $hasSoftDelete ? ! $p->trashed() : true;
            return $notTrashed && ($p->is_active ?? true);
        });

        $tierById = $tiers->keyBy('id');
        $tierByName = $tiers->keyBy(fn ($t) => mb_strtolower((string) $t->name));

        $allTasks = WorkspaceTask::with($hasTierTable ? ['project', 'assignee', 'slaTier'] : ['project', 'assignee'])
            ->when($projectId !== '' && $projectId !== 'all', fn ($q) => $q->where('project_id', (int) $projectId))
            ->orderBy('due_date')
            ->get();

        $now = now();

        $evaluated = $allTasks->map(function (WorkspaceTask $task) use ($activePolicies, $tierById, $tierByName, $tiers, $now) {
            $tier = ($task->sla_tier_id ? $tierById->get((int) $task->sla_tier_id) : null)
                ?? $tierByName->get(mb_strtolower((string) ($task->priority ?: 'Normal')))
                ?? $tiers->last();

            $tierName = (string) ($tier->name ?? ($task->priority ?: 'Normal'));

            // Cari override khusus milik project task ini; jika tidak ada, langsung pakai standar Master SLA Tier.
            $policy = $activePolicies->first(function (WorkspaceSlaPolicy $p) use ($task, $tier, $tierName) {
                if ((int) $p->project_id !== (int) $task->project_id) {
                    return false;
                }
                if ($tier && isset($tier->id) && (int) $tier->id > 0 && $p->sla_tier_id) {
                    return (int) $p->sla_tier_id === (int) $tier->id;
                }
                return mb_strtolower((string) $p->priority) === mb_strtolower($tierName);
            });

            $targetHours = $policy ? (int) $policy->target_hours : (int) ($tier->default_target_hours ?? 168);
            $atRiskHours = $policy ? (int) $policy->at_risk_threshold_hours : (int) ($tier->default_at_risk_hours ?? 24);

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

            $task->setAttribute('sla_tier_name', $tierName);
            $task->setAttribute('sla_tier_badge', $tier->badge_class ?? 'bg-light text-dark border');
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
        foreach ($tiers as $tier) {
            $tierName = (string) $tier->name;
            $tierTasks = $evaluated->filter(fn (WorkspaceTask $t) => mb_strtolower((string) $t->sla_tier_name) === mb_strtolower($tierName));
            $tierTotal = $tierTasks->count();
            $tierBreached = $tierTasks->where('sla_state', 'breached')->count();

            $projectOverride = ($projectId !== '' && $projectId !== 'all')
                ? $activePolicies->first(fn (WorkspaceSlaPolicy $p) => (int) $p->project_id === (int) $projectId && ((int) $p->sla_tier_id === (int) $tier->id || mb_strtolower((string) $p->priority) === mb_strtolower($tierName)))
                : null;

            $tierMatrix[] = [
                'priority' => $tierName,
                'badge_class' => $tier->badge_class ?? 'bg-secondary-subtle text-secondary border',
                'target_hours' => $projectOverride ? (int) $projectOverride->target_hours : (int) $tier->default_target_hours,
                'at_risk_threshold_hours' => $projectOverride ? (int) $projectOverride->at_risk_threshold_hours : (int) $tier->default_at_risk_hours,
                'target_compliance_pct' => $projectOverride ? (float) $projectOverride->target_compliance_pct : (float) $tier->default_compliance_pct,
                'is_overridden' => $projectOverride !== null,
                'total_tasks' => $tierTotal,
                'breached_tasks' => $tierBreached,
                'compliance_pct' => $tierTotal > 0 ? round((($tierTotal - $tierBreached) / $tierTotal) * 100, 1) : 100.0,
            ];
        }

        $filteredTasks = $evaluated->filter(function (WorkspaceTask $task) use ($priority, $slaState, $search) {
            if ($priority !== '' && $priority !== 'all' && mb_strtolower((string) $task->sla_tier_name) !== mb_strtolower($priority)) {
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
     * Menyimpan kebijakan SLA override baru untuk proyek dan Master SLA Tier tertentu.
     */
    public function store(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id');
        $tierId = (int) $this->getPayloadValue('sla_tier_id', 0);
        $tier = $tierId > 0 ? WorkspaceSlaTier::find($tierId) : null;

        if (! $tier) {
            return ResponseContract::bad_request('Master SLA Tier tidak ditemukan.');
        }

        $exists = WorkspaceSlaPolicy::where('project_id', $projectId)
            ->where('sla_tier_id', $tier->id)
            ->exists();

        if ($exists) {
            return ResponseContract::bad_request("Kebijakan SLA untuk tier '{$tier->name}' pada proyek ini sudah ada.");
        }

        $policy = WorkspaceSlaPolicy::create([
            'project_id' => $projectId,
            'sla_tier_id' => $tier->id,
            'priority' => $tier->name,
            'target_hours' => (int) $this->getPayloadValue('target_hours', $tier->default_target_hours),
            'at_risk_threshold_hours' => (int) $this->getPayloadValue('at_risk_threshold_hours', $tier->default_at_risk_hours),
            'target_compliance_pct' => (float) $this->getPayloadValue('target_compliance_pct', $tier->default_compliance_pct),
            'is_active' => true,
        ]);

        return ResponseContract::created("Kebijakan SLA '{$tier->name}' berhasil disimpan.", $policy);
    }

    /**
     * Memperbarui target jam dan threshold kebijakan SLA proyek.
     */
    public function update(): array
    {
        $policy = WorkspaceSlaPolicy::find((int) $this->getPayloadValue('policy_id'));

        if (! $policy) {
            return ResponseContract::not_found('Kebijakan SLA tidak ditemukan.');
        }

        $projectId = (int) $this->getPayloadValue('project_id', $policy->project_id);
        $tierId = (int) $this->getPayloadValue('sla_tier_id', $policy->sla_tier_id);
        $tier = WorkspaceSlaTier::find($tierId);

        if (! $tier) {
            return ResponseContract::bad_request('Master SLA Tier tidak ditemukan.');
        }

        $duplicate = WorkspaceSlaPolicy::where('id', '!=', $policy->id)
            ->where('project_id', $projectId)
            ->where('sla_tier_id', $tier->id)
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request("Kebijakan SLA untuk tier '{$tier->name}' pada proyek ini sudah ada.");
        }

        $policy->update([
            'project_id' => $projectId,
            'sla_tier_id' => $tier->id,
            'priority' => $tier->name,
            'target_hours' => (int) $this->getPayloadValue('target_hours', $policy->target_hours),
            'at_risk_threshold_hours' => (int) $this->getPayloadValue('at_risk_threshold_hours', $policy->at_risk_threshold_hours),
            'target_compliance_pct' => (float) $this->getPayloadValue('target_compliance_pct', $policy->target_compliance_pct),
        ]);

        return ResponseContract::success_ok("Kebijakan SLA '{$tier->name}' berhasil diperbarui.", $policy);
    }

    /**
     * Menghapus kebijakan SLA proyek (Soft Delete).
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

    /**
     * Memulihkan kebijakan SLA proyek yang terkena Soft Delete.
     */
    public function restore(): array
    {
        $policy = WorkspaceSlaPolicy::onlyTrashed()->find((int) $this->getPayloadValue('policy_id'));

        if (! $policy) {
            return ResponseContract::not_found('Kebijakan SLA terhapus tidak ditemukan.');
        }

        $duplicate = WorkspaceSlaPolicy::where('project_id', $policy->project_id)
            ->where('sla_tier_id', $policy->sla_tier_id)
            ->exists();

        if ($duplicate) {
            return ResponseContract::bad_request('Kebijakan SLA aktif untuk proyek dan tier ini sudah ada.');
        }

        $policy->restore();

        return ResponseContract::success_ok('Kebijakan SLA berhasil dipulihkan.', $policy);
    }

    /**
     * Mengambil Master SLA Tier aktif dengan fallback aman jika tabel belum dimigrasi.
     */
    private function getActiveTiers(): Collection
    {
        if (Schema::connection('db_sdnprojectmanagement')->hasTable('workspace_sla_tiers')) {
            $tiers = WorkspaceSlaTier::where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get();

            if ($tiers->isNotEmpty()) {
                return $tiers;
            }
        }

        return collect([
            (object) ['id' => 0, 'code' => 'URGENT', 'name' => 'Urgent', 'badge_class' => 'bg-danger-subtle text-danger border border-danger-subtle', 'default_target_hours' => 24, 'default_at_risk_hours' => 6, 'default_compliance_pct' => 98.0],
            (object) ['id' => 0, 'code' => 'HIGH', 'name' => 'High', 'badge_class' => 'bg-warning-subtle text-warning border border-warning-subtle', 'default_target_hours' => 72, 'default_at_risk_hours' => 16, 'default_compliance_pct' => 95.0],
            (object) ['id' => 0, 'code' => 'MEDIUM', 'name' => 'Medium', 'badge_class' => 'bg-info-subtle text-info border border-info-subtle', 'default_target_hours' => 168, 'default_at_risk_hours' => 24, 'default_compliance_pct' => 90.0],
            (object) ['id' => 0, 'code' => 'NORMAL', 'name' => 'Normal', 'badge_class' => 'bg-secondary-subtle text-secondary border border-secondary-subtle', 'default_target_hours' => 336, 'default_at_risk_hours' => 48, 'default_compliance_pct' => 85.0],
        ]);
    }
}
