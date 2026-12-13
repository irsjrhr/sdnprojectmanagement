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
        $resolveRequiredAbilities = function (?\Throwable $e, \Illuminate\Http\Request $request): array {
            $abilities = [];

            if ($e instanceof \Spatie\Permission\Exceptions\UnauthorizedException) {
                $abilities = array_merge($e->getRequiredRoles(), $e->getRequiredPermissions());
            } elseif ($e && $e->getPrevious() instanceof \Spatie\Permission\Exceptions\UnauthorizedException) {
                $prev = $e->getPrevious();
                $abilities = array_merge($prev->getRequiredRoles(), $prev->getRequiredPermissions());
            }

            if (empty($abilities) && $request->route()) {
                $authorizePrefix = \Illuminate\Auth\Middleware\Authorize::class.':';
                foreach ($request->route()->gatherMiddleware() as $middleware) {
                    if (! is_string($middleware)) {
                        continue;
                    }

                    if (str_starts_with($middleware, 'can:')) {
                        $param = substr($middleware, 4);
                        $ability = trim(explode(',', $param)[0] ?? '');
                        if ($ability !== '') {
                            $abilities[] = $ability;
                        }
                    } elseif (str_starts_with($middleware, $authorizePrefix)) {
                        $param = substr($middleware, strlen($authorizePrefix));
                        $ability = trim(explode(',', $param)[0] ?? '');
                        if ($ability !== '') {
                            $abilities[] = $ability;
                        }
                    } elseif (preg_match('/^(permission|role|role_or_permission):(.+)$/', $middleware, $matches)) {
                        foreach (explode('|', $matches[2]) as $part) {
                            $trimmed = trim($part);
                            if ($trimmed !== '') {
                                $abilities[] = $trimmed;
                            }
                        }
                    }
                }
            }

            return array_values(array_unique(array_filter($abilities)));
        };

        $renderAppForbidden = function (\Illuminate\Http\Request $request, ?\Throwable $e = null) use ($resolveRequiredAbilities) {
            $requiredAbilities = $resolveRequiredAbilities($e, $request);
            $label = implode(' / ', $requiredAbilities);
            $message = $label !== ''
                ? "[Autorisasi Aplikasi] Anda tidak memiliki hak akses '{$label}' untuk tindakan ini."
                : '[Autorisasi Aplikasi] Anda tidak memiliki hak akses untuk tindakan ini.';

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'auth_scope' => 'application',
                    'required_permissions' => $requiredAbilities,
                    'message' => $message,
                ], 403);
            }

            return response()->view('errors.403', [
                'message' => $message,
                'authScope' => 'application',
                'requiredPermissions' => $requiredAbilities,
            ], 403);
        };

        $exceptions->render(function (\Spatie\Permission\Exceptions\UnauthorizedException $e, \Illuminate\Http\Request $request) use ($renderAppForbidden) {
            return $renderAppForbidden($request, $e);
        });

        $exceptions->render(function (\Illuminate\Auth\Access\AuthorizationException $e, \Illuminate\Http\Request $request) use ($renderAppForbidden) {
            return $renderAppForbidden($request, $e);
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException $e, \Illuminate\Http\Request $request) use ($renderAppForbidden) {
            if (str_starts_with($e->getMessage(), '[Autorisasi Project]')) {
                return null;
            }

            return $renderAppForbidden($request, $e);
        });
    })->create();
