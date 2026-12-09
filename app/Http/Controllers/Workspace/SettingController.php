<?php

namespace App\Http\Controllers\Workspace;

use App\Http\Controllers\Controller;
use App\Services\WorkspaceServices\FaceCade\WorkspaceSettingFacade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pengaturan utama workspace.
     * @route GET /workspace/setting (workspace.setting)
     */
    public function index(): View
    {
        $res = WorkspaceSettingFacade::execute('get_data', recordLog: false);

        return view('workspace.setting.index', [
            'settings' => $res['data']['settings'] ?? [],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? null),
        ]);
    }

    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: SERVICE / SERVER BE (Mutasi Data via 3-Tier Services Pipeline)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Memvalidasi dan menyimpan pengaturan workspace per grup melalui WorkspaceSettingFacade.
     * @route PUT /workspace/api-data/setting (workspace.setting.update)
     */
    public function update(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'setting_group' => 'required|in:general,notifications,api_keys,security',
            'settings' => 'required|array',
        ]);

        $validated['updated_by'] = $request->user()?->id;
        $res = WorkspaceSettingFacade::execute('update', $validated);

        return $this->crudResponse($request, $res, 'workspace.setting', 'Gagal menyimpan pengaturan workspace.');
    }
}
