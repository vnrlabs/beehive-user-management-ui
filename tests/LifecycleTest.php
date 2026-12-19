<?php

declare(strict_types=1);
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\LocalUser;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\Http\LifecycleController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class LifecycleTest extends UiHostTestCase
{
    public function test_confirmation_and_core_transitions_preserve_account_history(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, ...array_values(LifecycleController::ABILITIES));
            $path = '/admin/users/'.$account->id.'/lifecycle/';
            $kernel = $app->make(Kernel::class);
            self::assertSame(200, $kernel->handle(Request::create($path.'deactivate'))->getStatusCode());
            self::assertSame(419, $kernel->handle(Request::create($path.'deactivate', 'POST'))->getStatusCode());
            self::assertTrue($account->fresh()->is_active);
            $controller = $app->make(LifecycleController::class);
            $submit = static fn ($operation, array $body) => $controller->submit(Request::create($path.$operation, 'POST', $body), $app->make(UserService::class), $app->make(Gate::class), (string) $account->id, $operation);
            $submit('deactivate', []);
            self::assertTrue($account->fresh()->is_active);
            $submit('deactivate', ['confirmed' => '1']);
            self::assertFalse($account->fresh()->is_active);
            $submit('delete', ['confirmed' => '1']);
            self::assertNull(LocalUser::find($account->id));
            $submit('restore', ['confirmed' => '1']);
            self::assertFalse($account->fresh()->is_active);
            self::assertSame('member@example.test', $account->fresh()->email);
        });
    }
}
