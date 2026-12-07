<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Mengembalikan respons terstandar JSON (untuk request AJAX) atau RedirectResponse (untuk form non-AJAX).
     */
    protected function crudResponse(Request $request, array $res, string $redirectRoute, string $fallbackError): RedirectResponse|JsonResponse
    {
        $success = (bool) ($res['success'] ?? false);
        $message = (string) ($res['message'] ?? ($success ? 'Operasi berhasil.' : $fallbackError));

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => $success,
                'message' => $message,
                'data' => $res['data'] ?? null,
            ], (int) ($res['http_status'] ?? ($success ? 200 : 422)));
        }

        return $success
            ? redirect()->route($redirectRoute)->with('success', $message)
            : back()->withInput()->with('error', $message);
    }
}
