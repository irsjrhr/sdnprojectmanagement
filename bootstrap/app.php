<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'project.can' => \App\Http\Middleware\CheckProjectPermission::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('workspace.kanban-project'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $renderAppForbidden = function (\Illuminate\Http\Request $request) {
            $message = '[Autorisasi Aplikasi] Anda tidak memiliki hak akses untuk tindakan ini.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'auth_scope' => 'application',
                    'message' => $message,
                ], 403);
            }

            return response()->view('errors.403', [
                'message' => $message,
                'authScope' => 'application',
            ], 403);
        };

        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, \Illuminate\Http\Request $request) use ($renderAppForbidden) {
            return $renderAppForbidden($request);
        });

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, \Illuminate\Http\Request $request) use ($renderAppForbidden) {
            return $renderAppForbidden($request);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, \Illuminate\Http\Request $request) use ($renderAppForbidden) {
            if (str_starts_with($e->getMessage(), '[Autorisasi Project]')) {
                return null;
            }

            return $renderAppForbidden($request);
        });
    })->create();
