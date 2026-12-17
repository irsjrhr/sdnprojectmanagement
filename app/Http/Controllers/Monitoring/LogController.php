<?php

namespace App\Http\Controllers\Monitoring;

use App\Http\Controllers\Controller;
use App\Services\MonitoringServices\FaceCade\MonitoringLogFacade;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogController extends Controller
{
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++
    // SECTION: VIEW / CLIENT FE (Rendering Shell & Partial HTML Async)
    // +++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++++

    /**
     * Menampilkan halaman pemantauan Log Model Observer (log_models).
     * @route GET /monitoring/logs/models (monitoring.logs.models)
     */
    public function models(): View
    {
        return view('monitoring.logs.models');
    }

    /**
     * Memuat partial HTML daftar Log Model secara asynchronous.
     * @route GET /monitoring/logs/models/async (monitoring.logs.models.async)
     */
    public function modelsAsync(Request $request): View
    {
        $res = MonitoringLogFacade::execute(
            'get_model_logs',
            $request->only(['search', 'event', 'per_page', 'page']),
            recordLog: false
        );

        return view('monitoring.logs.models_async', [
            'logs' => $res['data']['logs'] ?? collect(),
            'charts' => $res['data']['charts'] ?? ['byEvent' => [], 'byTable' => []],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat Log Model.'),
        ]);
    }

    /**
     * Menampilkan halaman pemantauan Log Services Pipeline (log_services).
     * @route GET /monitoring/logs/services (monitoring.logs.services)
     */
    public function services(): View
    {
        return view('monitoring.logs.services');
    }

    /**
     * Memuat partial HTML daftar Log Services secara asynchronous.
     * @route GET /monitoring/logs/services/async (monitoring.logs.services.async)
     */
    public function servicesAsync(Request $request): View
    {
        $res = MonitoringLogFacade::execute(
            'get_service_logs',
            $request->only(['search', 'status', 'per_page', 'page']),
            recordLog: false
        );

        return view('monitoring.logs.services_async', [
            'logs' => $res['data']['logs'] ?? collect(),
            'charts' => $res['data']['charts'] ?? ['byStatus' => [], 'byService' => []],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat Log Services.'),
        ]);
    }

    /**
     * Menampilkan halaman pemantauan Log Login & Autentikasi (log_logins).
     * @route GET /monitoring/logs/logins (monitoring.logs.logins)
     */
    public function logins(): View
    {
        return view('monitoring.logs.logins');
    }

    /**
     * Memuat partial HTML daftar Log Login secara asynchronous.
     * @route GET /monitoring/logs/logins/async (monitoring.logs.logins.async)
     */
    public function loginsAsync(Request $request): View
    {
        $res = MonitoringLogFacade::execute(
            'get_login_logs',
            $request->only(['search', 'event', 'auth_provider', 'per_page', 'page']),
            recordLog: false
        );

        return view('monitoring.logs.logins_async', [
            'logs' => $res['data']['logs'] ?? collect(),
            'charts' => $res['data']['charts'] ?? ['byEvent' => [], 'byProvider' => []],
            'dbError' => ($res['success'] ?? false) ? null : ($res['message'] ?? 'Gagal memuat Log Login.'),
        ]);
    }
}
