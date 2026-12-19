<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use VnrLabs\Beehive\UiShell\Navigation\NavigationContributor;
use VnrLabs\Beehive\UserManagement\UserPermissions;

final class UserManagementUiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/user-management-ui.php', 'user-management-ui');
    }

    public function boot(): void
    {
        $this->app->make(Identifiers::class)->configuration();
        $router = $this->app->make(Router::class);
        if ($router->getBindingCallback('accessAccount') === null) {
            $router->bind('accessAccount', fn (string $id) => ($this->app->make(AccountBinding::class))($id));
        }
        $destinations = config('access-control-ui.return_destinations');
        config(['access-control-ui.return_destinations' => $destinations + [
            'userManagementAccess' => ['route' => 'user-management-ui.users.access', 'ability' => UserPermissions::USER_READ, 'parameter' => 'user'],
        ]]);
        $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
        if (config('ui-shell.admin.enabled')) {
            $this->app->tag(UserNavigation::class, NavigationContributor::class);
        }
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'user-management-ui');
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'user-management-ui');
        if ($this->app->runningInConsole()) {
            $this->publishes([__DIR__.'/../config/user-management-ui.php' => config_path('user-management-ui.php')], 'user-management-ui-config');
        }
    }
}
