<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\Http\AccountProfileController;
use VnrLabs\Beehive\UserManagementUi\ProfileInput;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class AccountEditTest extends UiHostTestCase
{
    public function test_profile_update_only_accepts_enabled_profile_fields(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, UserPermissions::USER_UPDATE);
            $account->forceFill(['username' => 'chosen', 'email_verified_at' => now(), 'password' => 'fixture-hash'])->saveOrFail();
            $app['session.store']->start();
            $controller = $app->make(AccountProfileController::class);
            $update = static fn (array $body) => $controller->update(Request::create('/admin/users/'.$account->id, 'PATCH', $body), $app->make(UserService::class), $app->make(Gate::class), $app->make(ProfileInput::class), (string) $account->id);
            $update(['name' => 'Renamed', 'password' => 'ignored', 'is_active' => '0']);
            self::assertSame('Renamed', $account->fresh()->name);
            self::assertSame('fixture-hash', $account->fresh()->password);
            self::assertTrue($account->fresh()->is_active);
            self::assertNotNull($account->fresh()->email_verified_at);
            $update(['email' => '', 'mobile' => '+12125550123']);
            self::assertSame('member@example.test', $account->fresh()->email);
            $update(['email' => 'changed@example.test', 'username' => null]);
            self::assertNull($account->fresh()->email_verified_at);
            self::assertNull($account->fresh()->username);
        });
    }
}
