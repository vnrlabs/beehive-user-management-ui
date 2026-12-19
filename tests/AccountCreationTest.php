<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\LocalUser;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\Http\AccountProfileController;
use VnrLabs\Beehive\UserManagementUi\ProfileInput;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class AccountCreationTest extends UiHostTestCase
{
    public function test_provisioning_validates_identifiers_and_never_flashes_passwords(): void
    {
        $this->inHost(function (Application $app): void {
            AccountsUiFixture::install($app, UserPermissions::USER_CREATE);
            $app['session.store']->start();
            $controller = $app->make(AccountProfileController::class);
            $store = static fn (array $data) => $controller->store(Request::create('/admin/users', 'POST', $data), $app->make(UserService::class), $app->make(Gate::class), $app->make(ProfileInput::class));
            $store(['name' => 'Missing', 'mobile' => '+15555555555', 'password' => 'discard-this-password']);
            self::assertSame(1, LocalUser::count());
            self::assertNull($app['session.store']->getOldInput('password'));
            $store(['name' => 'No credential', 'email' => 'new@example.test', 'active' => '0']);
            $new = LocalUser::where('email', 'new@example.test')->firstOrFail();
            self::assertFalse($new->is_active);
            self::assertNull($new->password);
            self::assertNull($new->email_verified_at);
            $store(['name' => 'Duplicate', 'email' => 'NEW@example.test']);
            self::assertSame(2, LocalUser::count());
            $secret = 'fixture-long-password';
            $store(['name' => 'Permanent', 'email' => 'pw@example.test', 'credential_mode' => 'permanent', 'password' => $secret, 'password_confirmation' => $secret]);
            self::assertTrue($app['hash']->check($secret, LocalUser::where('email', 'pw@example.test')->firstOrFail()->password));
            self::assertNull($app['session.store']->getOldInput('password'));
        });
    }
}
