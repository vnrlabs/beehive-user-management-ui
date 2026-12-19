<?php

declare(strict_types=1);
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\PasswordService;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\Http\PasswordController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class PasswordResetTest extends UiHostTestCase
{
    public function test_reset_requires_matching_input_and_does_not_flash_secrets(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, UserPermissions::PASSWORD_RESET);
            $app['session.store']->start();
            $gate = $app->make(Gate::class);
            $controller = $app->make(PasswordController::class);
            $secret = 'fixture-new-long-password';
            $reset = static fn ($confirmation) => $controller->reset(Request::create('/', 'POST', ['password' => $secret, 'password_confirmation' => $confirmation]), $app->make(UserService::class), $app->make(PasswordService::class), $gate, (string) $account->id);
            $reset('wrong');
            self::assertNull($account->fresh()->password);
            $reset($secret);
            self::assertTrue($app['hash']->check($secret, $account->fresh()->password));
            self::assertNull($app['session.store']->getOldInput('password'));
        });
    }
}
