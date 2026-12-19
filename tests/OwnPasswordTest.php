<?php

declare(strict_types=1);
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\LocalUser;
use VnrLabs\Beehive\UserManagement\PasswordService;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagementUi\Http\PasswordController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class OwnPasswordTest extends UiHostTestCase
{
    public function test_password_change_uses_trusted_account_and_never_flashes_input(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::PASSWORD_CHANGE);
            config(['user-management.model' => PasswordOwner::class]);
            $old = 'fixture-current-password';
            $account->forceFill(['password' => $app['hash']->make($old), 'must_change_password' => true])->saveOrFail();
            $app['auth']->guard()->setUser(PasswordOwner::findOrFail($account->id));
            $gate = $app->make(Gate::class);
            $gate->define(UserPermissions::PASSWORD_CHANGE, static fn (PasswordOwner $actor): bool => true);
            $app['session.store']->start();
            $controller = $app->make(PasswordController::class);
            $new = 'fixture-replacement-password';
            $change = static fn ($current) => $controller->change(Request::create('/', 'POST', ['current_password' => $current, 'password' => $new, 'password_confirmation' => $new, 'user' => 999, 'return' => 'https://outside.example']), $app->make(PasswordService::class), $gate);
            $change('wrong');
            self::assertTrue($account->fresh()->must_change_password);
            self::assertStringNotContainsString('outside.example', $change($old)->getTargetUrl());
            self::assertTrue($app['hash']->check($new, $account->fresh()->password));
            self::assertFalse($account->fresh()->must_change_password);
            self::assertNull($app['session.store']->getOldInput('current_password'));
        });
    }
}

final class PasswordOwner extends LocalUser implements Authorizable
{
    use Illuminate\Foundation\Auth\Access\Authorizable;
}
