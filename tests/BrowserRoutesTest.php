<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class BrowserRoutesTest extends UiHostTestCase
{
    public function test_guest_and_denied_reads_fail_and_menu_respects_separate_grants(): void
    {
        $this->inHost(function (Application $app): void {
            $app['router']->get('/login', static fn () => 'login')->name('login');
            $app['router']->getRoutes()->refreshNameLookups();
            $kernel = $app->make(Kernel::class);
            self::assertSame('/ops/users', route('user-management-ui.users.index', absolute: false));
            self::assertSame(302, $kernel->handle(Request::create('/ops/users/42'))->getStatusCode());
            $app['auth']->guard()->setUser((new User)->forceFill(['id' => 1]));
            self::assertSame(403, $kernel->handle(Request::create('/ops/users/42'))->getStatusCode());
            self::assertSame(403, $kernel->handle(Request::create('/ops/users/my-account/password'))->getStatusCode());
            $menu = static fn () => Blade::render('<x-ui-shell::navigation area="admin" />');
            self::assertStringNotContainsString('data-navigation-key="user-management-ui.users"', $menu());
            $app->make(Gate::class)->define(UserPermissions::USER_READ, static fn () => true);
            self::assertStringContainsString('data-navigation-key="user-management-ui.users"', $menu());
            self::assertStringNotContainsString('data-navigation-key="user-management-ui.password"', $menu());
            $app->make(Gate::class)->define(UserPermissions::PASSWORD_CHANGE, static fn () => true);
            self::assertStringContainsString('data-navigation-key="user-management-ui.password"', $menu());
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ);
            $hooks = new class implements HookDispatcher
            {
                public array $slots = [];

                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    $this->slots[$name] = $arguments?->all();

                    return $value;
                }
            };
            $app->instance(HookDispatcher::class, $hooks);
            self::assertSame(200, $kernel->handle(Request::create('/ops/users/'.$account->id))->getStatusCode());
            self::assertSame([
                'user-management-ui.user.details.before' => ['userId' => $account->id],
                'user-management-ui.user.details.actions' => ['userId' => $account->id],
                'user-management-ui.user.details.after' => ['userId' => $account->id],
            ], $hooks->slots);
        }, static fn (Application $app) => $app['config']->set(['user-management-ui.prefix' => 'ops/users', 'ui-shell.admin.enabled' => true]));
    }
}
