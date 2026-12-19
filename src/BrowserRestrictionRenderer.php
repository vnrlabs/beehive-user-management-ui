<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use VnrLabs\Beehive\PlatformFoundation\Exceptions\ProblemMappingRegistry;
use VnrLabs\Beehive\UserManagement\UserPermissions;

final class BrowserRestrictionRenderer
{
    public static function register(Exceptions $exceptions, ?Closure $browser = null): void
    {
        $exceptions->render(static function (Throwable $error, Request $request) use ($browser): ?Response {
            if ($request->expectsJson() || $request->is('api', 'api/*') || ($browser !== null && ! $browser($request))) {
                return null;
            }

            return app(self::class)->render($error, $request);
        });
    }

    public function render(Throwable $error, Request $request): ?Response
    {
        if ($request->expectsJson() || $request->is('api', 'api/*')) {
            return null;
        }
        $reason = app(ProblemMappingRegistry::class)->restrictionFor($error);
        $routes = config('user-management-ui.restrictions.routes', []);
        if ($reason === null || ! isset($routes[$reason->code])) {
            return null;
        }

        $session = $request->user() !== null;
        $route = $routes[$reason->code];
        if ($session && is_string($route) && Route::has($route) && ! in_array($request->route()?->getName(), $routes, true)
            && ($route !== 'user-management-ui.password.change' || app(Gate::class)->allows(UserPermissions::PASSWORD_CHANGE))) {
            try {
                $path = route($route, absolute: false);
                if (str_starts_with($path, '/') && ! str_starts_with($path, '//') && $request->getPathInfo() !== parse_url($path, PHP_URL_PATH)) {
                    return redirect()->to($path)->with('user-management-ui.restriction', $reason->code);
                }
            } catch (UrlGenerationException) {
                // Use the safe local fallback for an unusable host route.
            }
        }

        return response()->view('user-management-ui::restricted', ['restriction' => null, 'authenticated' => $session], 403, ['Cache-Control' => 'no-store']);
    }
}
