<?php

declare(strict_types=1);

namespace App\Services\WorkspaceServices\BusinessClass;

use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectGithubConfig;
use App\Services\Core\Pattern\BaseBusinessService;
use App\Services\Core\Pattern\ResponseContract;
use Carbon\Carbon;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class GithubService extends BaseBusinessService
{
    protected static ?bool $hasConfigTable = null;

    /**
     * Memeriksa apakah tabel workspace_project_github_configs tersedia di database.
     */
    public static function hasConfigTable(): bool
    {
        if (self::$hasConfigTable === null) {
            try {
                self::$hasConfigTable = Schema::connection('db_sdnprojectmanagement')
                    ->hasTable('workspace_project_github_configs');
            } catch (\Throwable) {
                self::$hasConfigTable = false;
            }
        }

        return self::$hasConfigTable;
    }

    /**
     * Mengambil data GitHub Stream (branches, commits, events, compare, contributors) untuk proyek aktif.
     */
    public function get_stream_data(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $project = WorkspaceProject::with(['lead', 'members'])->find($projectId);

        if (! $project) {
            return ResponseContract::not_found('Proyek tidak ditemukan.');
        }

        if (! self::hasConfigTable()) {
            return ResponseContract::success_ok('Tabel konfigurasi GitHub belum tersedia.', [
                'project' => $project,
                'tableReady' => false,
                'configured' => false,
                'config' => null,
            ]);
        }

        $config = WorkspaceProjectGithubConfig::where('project_id', $projectId)
            ->where('is_active', true)
            ->first();

        if (! $config) {
            return ResponseContract::success_ok('Repository GitHub belum ditautkan.', [
                'project' => $project,
                'tableReady' => true,
                'configured' => false,
                'config' => null,
            ]);
        }

        $activeBranch = trim((string) $this->getPayloadValue('branch', '')) ?: ($config->default_branch ?: 'main');
        $compareBase = trim((string) $this->getPayloadValue('compare_base', ''));
        $compareHead = trim((string) $this->getPayloadValue('compare_head', ''));
        $forceRefresh = (bool) $this->getPayloadValue('force_refresh', false);

        $cacheKey = "ws_github_stream:{$projectId}:" . md5("{$config->repo_owner}/{$config->repo_name}:{$activeBranch}:{$compareBase}:{$compareHead}");
        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $stream = Cache::remember($cacheKey, now()->addMinutes(3), function () use ($config, $activeBranch, $compareBase, $compareHead) {
            return $this->fetchFromGithubApi($config, $activeBranch, $compareBase, $compareHead);
        });

        return ResponseContract::success_ok('Data GitHub Stream dimuat.', [
            'project' => $project,
            'tableReady' => true,
            'configured' => true,
            'config' => $config,
            'activeBranch' => $activeBranch,
            'stream' => $stream,
        ]);
    }

    /**
     * Memaksa sinkronisasi ulang dari GitHub API dan memperbarui last_synced_at.
     */
    public function sync_stream(): array
    {
        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $branch = trim((string) $this->getPayloadValue('branch', ''));

        if (! self::hasConfigTable()) {
            return ResponseContract::bad_request('Tabel workspace_project_github_configs belum tersedia.');
        }

        $config = WorkspaceProjectGithubConfig::where('project_id', $projectId)
            ->where('is_active', true)
            ->first();

        if (! $config) {
            return ResponseContract::bad_request('Repository GitHub proyek belum dikonfigurasi.');
        }

        $activeBranch = $branch !== '' ? $branch : ($config->default_branch ?: 'main');
        $cacheKey = "ws_github_stream:{$projectId}:" . md5("{$config->repo_owner}/{$config->repo_name}:{$activeBranch}::");
        Cache::forget($cacheKey);

        $stream = $this->fetchFromGithubApi($config, $activeBranch, '', '');

        if (empty($stream['error'])) {
            $config->update([
                'last_synced_at' => now(),
                'updated_by' => auth()->id(),
            ]);
            Cache::put($cacheKey, $stream, now()->addMinutes(3));
        }

        return empty($stream['error'])
            ? ResponseContract::success_ok("GitHub Stream '{$config->fullRepo()}' berhasil disinkronkan.", ['stream' => $stream])
            : ResponseContract::bad_request($stream['error']);
    }

    /**
     * Menyimpan atau memperbarui konfigurasi repository GitHub untuk proyek.
     */
    public function save_config(): array
    {
        if (! self::hasConfigTable()) {
            return ResponseContract::bad_request('Tabel workspace_project_github_configs belum tersedia. Jalankan DDL terlebih dahulu.');
        }

        $projectId = (int) $this->getPayloadValue('project_id', 0);
        $repoInput = trim((string) $this->getPayloadValue('repository', ''));
        $defaultBranch = trim((string) $this->getPayloadValue('default_branch', 'main')) ?: 'main';
        $accessToken = trim((string) $this->getPayloadValue('access_token', ''));

        [$owner, $repo] = $this->parseRepositoryInput($repoInput);

        if ($owner === '' || $repo === '') {
            throw ValidationException::withMessages([
                'repository' => 'Format repository tidak valid. Gunakan "owner/repo" atau URL GitHub.',
            ]);
        }

        $existing = WorkspaceProjectGithubConfig::where('project_id', $projectId)->first();

        $payload = [
            'project_id' => $projectId,
            'repo_owner' => $owner,
            'repo_name' => $repo,
            'default_branch' => $defaultBranch,
            'is_active' => true,
            'updated_by' => auth()->id(),
        ];

        if ($accessToken !== '') {
            $payload['access_token_encrypted'] = $accessToken;
        }

        if ($existing) {
            $existing->update($payload);
            $config = $existing->fresh();
        } else {
            $config = WorkspaceProjectGithubConfig::create($payload);
        }

        Cache::forget("ws_github_stream:{$projectId}:" . md5("{$owner}/{$repo}:{$defaultBranch}::"));

        return ResponseContract::success_ok("Repository '{$owner}/{$repo}' berhasil ditautkan.", [
            'config' => $config,
        ]);
    }

    /**
     * Mengambil branches, commits, events, compare diff, dan contributors dari GitHub REST API v3.
     *
     * @return array<string, mixed>
     */
    protected function fetchFromGithubApi(
        WorkspaceProjectGithubConfig $config,
        string $branch,
        string $compareBase,
        string $compareHead
    ): array {
        $owner = $config->repo_owner;
        $repo = $config->repo_name;
        $baseUrl = "https://api.github.com/repos/{$owner}/{$repo}";

        $result = [
            'connected' => false,
            'error' => null,
            'branches' => [],
            'commits' => [],
            'events' => [],
            'contributors' => [],
            'compare' => null,
            'compareBase' => $compareBase ?: ($config->default_branch ?: 'main'),
            'compareHead' => $compareHead ?: $branch,
        ];

        try {
            $client = $this->buildHttpClient($config);

            $branchesRes = $client->get("{$baseUrl}/branches", ['per_page' => 25]);
            if (! $branchesRes->successful()) {
                $result['error'] = $this->formatGithubError($branchesRes->status(), $branchesRes->json('message'), "{$owner}/{$repo}");

                return $result;
            }

            $result['connected'] = true;
            $result['branches'] = collect($branchesRes->json() ?? [])
                ->pluck('name')
                ->filter()
                ->values()
                ->all();

            $commitsRes = $client->get("{$baseUrl}/commits", [
                'sha' => $branch,
                'per_page' => 15,
            ]);
            if ($commitsRes->successful()) {
                $result['commits'] = collect($commitsRes->json() ?? [])->map(function (array $c) {
                    $dateStr = $c['commit']['author']['date'] ?? null;

                    return [
                        'sha' => substr((string) ($c['sha'] ?? ''), 0, 7),
                        'full_sha' => (string) ($c['sha'] ?? ''),
                        'message' => strtok((string) ($c['commit']['message'] ?? ''), "\n") ?: '-',
                        'author' => (string) ($c['commit']['author']['name'] ?? ($c['author']['login'] ?? 'Unknown')),
                        'avatar' => $c['author']['avatar_url'] ?? null,
                        'date_human' => $dateStr ? Carbon::parse($dateStr)->diffForHumans() : '-',
                        'url' => (string) ($c['html_url'] ?? '#'),
                    ];
                })->values()->all();
            }

            $eventsRes = $client->get("{$baseUrl}/events", ['per_page' => 15]);
            if ($eventsRes->successful()) {
                $result['events'] = collect($eventsRes->json() ?? [])->map(function (array $ev) {
                    $type = (string) ($ev['type'] ?? 'Event');
                    $payload = $ev['payload'] ?? [];
                    $summary = match ($type) {
                        'PushEvent' => count($payload['commits'] ?? []) . ' commit(s) ke ' . ($payload['ref'] ?? '-'),
                        'PullRequestEvent' => ucfirst((string) ($payload['action'] ?? 'updated')) . ' PR #' . ($payload['number'] ?? ''),
                        'CreateEvent' => 'Create ' . ($payload['ref_type'] ?? 'ref') . ' ' . ($payload['ref'] ?? ''),
                        default => $type,
                    };

                    return [
                        'type' => $type,
                        'actor' => (string) ($ev['actor']['login'] ?? 'user'),
                        'summary' => $summary,
                        'date_human' => ! empty($ev['created_at']) ? Carbon::parse($ev['created_at'])->diffForHumans() : '-',
                    ];
                })->values()->all();
            }

            $contribRes = $client->get("{$baseUrl}/contributors", ['per_page' => 8]);
            if ($contribRes->successful()) {
                $result['contributors'] = collect($contribRes->json() ?? [])->map(function (array $u) {
                    return [
                        'login' => (string) ($u['login'] ?? 'user'),
                        'avatar' => $u['avatar_url'] ?? null,
                        'contributions' => (int) ($u['contributions'] ?? 0),
                        'url' => (string) ($u['html_url'] ?? '#'),
                    ];
                })->values()->all();
            }

            $baseRef = $result['compareBase'];
            $headRef = $result['compareHead'];
            if ($baseRef !== '' && $headRef !== '' && $baseRef !== $headRef) {
                $cmpRes = $client->get("{$baseUrl}/compare/{$baseRef}...{$headRef}");
                if ($cmpRes->successful()) {
                    $cmp = $cmpRes->json() ?? [];
                    $result['compare'] = [
                        'status' => (string) ($cmp['status'] ?? 'identical'),
                        'ahead_by' => (int) ($cmp['ahead_by'] ?? 0),
                        'behind_by' => (int) ($cmp['behind_by'] ?? 0),
                        'total_commits' => (int) ($cmp['total_commits'] ?? 0),
                        'files' => collect($cmp['files'] ?? [])->take(15)->map(fn (array $f) => [
                            'filename' => (string) ($f['filename'] ?? ''),
                            'status' => (string) ($f['status'] ?? 'modified'),
                            'additions' => (int) ($f['additions'] ?? 0),
                            'deletions' => (int) ($f['deletions'] ?? 0),
                        ])->values()->all(),
                    ];
                }
            }
        } catch (\Throwable $e) {
            $result['error'] = 'Tidak dapat terhubung ke GitHub API: ' . $e->getMessage();
        }

        return $result;
    }

    protected function buildHttpClient(WorkspaceProjectGithubConfig $config): PendingRequest
    {
        $token = trim((string) ($config->access_token_encrypted ?: env('GITHUB_DEFAULT_TOKEN', '')));

        $req = Http::timeout(10)
            ->withHeaders([
                'Accept' => 'application/vnd.github+json',
                'User-Agent' => 'SDN-ProjectManagement-Workspace',
                'X-GitHub-Api-Version' => '2022-11-28',
            ]);

        if ($token !== '') {
            $req = $req->withToken($token);
        }

        return $req;
    }

    protected function formatGithubError(int $status, ?string $apiMsg, string $repo): string
    {
        return match ($status) {
            401 => 'Token akses GitHub tidak valid atau kedaluwarsa (401). Perbarui token pada konfigurasi repo.',
            403 => 'Akses ditolak atau rate limit GitHub API tercapai (403): ' . ($apiMsg ?? 'Forbidden'),
            404 => "Repository '{$repo}' tidak ditemukan atau bersifat private tanpa token akses (404).",
            default => "GitHub API mengembalikan error ({$status}): " . ($apiMsg ?? 'Unknown error'),
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function parseRepositoryInput(string $input): array
    {
        $cleaned = trim($input);
        $cleaned = preg_replace('#^https?://(www\.)?github\.com/#i', '', $cleaned) ?? $cleaned;
        $cleaned = preg_replace('#\.git$#i', '', $cleaned) ?? $cleaned;
        $cleaned = trim($cleaned, "/ \t\n\r\0\x0B");

        $parts = array_values(array_filter(explode('/', $cleaned), fn ($p) => $p !== ''));
        if (count($parts) < 2) {
            return ['', ''];
        }

        return [$parts[0], $parts[1]];
    }
}
