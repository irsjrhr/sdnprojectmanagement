<?php

namespace App\Http\Middleware;

use App\Models\WorkspaceBoard;
use App\Models\WorkspaceDocument;
use App\Models\WorkspaceProject;
use App\Models\WorkspaceProjectModelHasRole;
use App\Models\WorkspaceTask;
use App\Services\WorkspaceServices\ProjectAuthorizationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckProjectPermission
{
    public function __construct(protected ProjectAuthorizationService $projectAuth)
    {
    }

    /**
     * Memvalidasi hak akses user pada proyek tertentu berdasarkan permission proyek.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Unauthenticated.');
        }

        if ($this->projectAuth->isSuperAdmin($user)) {
            return $next($request);
        }

        $projectId = $this->extractProjectId($request);

        // Jika operasi bersifat lintas/global workspace (tanpa project_id spesifik), lewati pengecekan per-project.
        if (! $projectId) {
            return $next($request);
        }

        $permissionList = [];
        foreach ($permissions as $item) {
            foreach (explode('|', $item) as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '') {
                    $permissionList[] = $trimmed;
                }
            }
        }
        $permissionList = array_values(array_unique($permissionList));

        if (! $this->projectAuth->canPermissionInProject($user, $projectId, $permissionList)) {
            $label = implode(' / ', $permissionList);
            $message = "[Autorisasi Project] Anda tidak memiliki hak akses '{$label}' pada proyek ini.";
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'auth_scope' => 'project',
                    'message' => $message,
                ], 403);
            }
            abort(403, $message);
        }

        return $next($request);
    }

    /**
     * Mengekstrak project_id dari input request atau route model binding.
     */
    protected function extractProjectId(Request $request): ?int
    {
        $direct = $request->input('project_id') ?? $request->query('project_id');
        if ($direct !== null && $direct !== '' && is_numeric($direct)) {
            return (int) $direct;
        }

        $projectParam = $request->route('project');
        if ($projectParam instanceof WorkspaceProject) {
            return (int) $projectParam->id;
        }
        if (is_numeric($projectParam)) {
            return (int) $projectParam;
        }

        $taskParam = $request->route('task');
        if ($taskParam instanceof WorkspaceTask) {
            return (int) $taskParam->project_id;
        }

        $docParam = $request->route('document');
        if ($docParam instanceof WorkspaceDocument && $docParam->project_id) {
            return (int) $docParam->project_id;
        }

        $docIdInput = $request->input('document_id');
        if ($docIdInput !== null && $docIdInput !== '' && is_numeric($docIdInput)) {
            $docProjectId = WorkspaceDocument::where('id', (int) $docIdInput)->value('project_id');
            if ($docProjectId) {
                return (int) $docProjectId;
            }
        }

        $memberParam = $request->route('member');
        if ($memberParam instanceof WorkspaceProjectModelHasRole) {
            return (int) $memberParam->project_id;
        }

        $boardParam = $request->route('board');
        if ($boardParam instanceof WorkspaceBoard) {
            return $this->projectAuth->resolveBoardProjectId($boardParam);
        }

        return null;
    }
}
