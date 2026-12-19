<?php

declare(strict_types=1);
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\Http\VerificationController;
use VnrLabs\Beehive\UserManagementUi\Identifiers;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class VerificationTest extends UiHostTestCase
{
    public function test_email_and_mobile_verification_use_separate_protected_core_operations(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, UserPermissions::USER_VERIFY_EMAIL, UserPermissions::USER_VERIFY_MOBILE);
            $account->forceFill(['mobile' => '+12125550123'])->saveOrFail();
            config(['user-management-ui.identifiers.enabled' => ['email', 'username', 'mobile']]);
            $app['session.store']->start();
            $controller = $app->make(VerificationController::class);
            $change = static fn ($field, $intent) => $controller->submit(Request::create('/', 'POST', ['confirmed' => '1']), $app->make(UserService::class), $app->make(Gate::class), $app->make(Identifiers::class), (string) $account->id, $field, $intent);
            $change('email', 'verify');
            self::assertNotNull($account->fresh()->email_verified_at);
            self::assertNull($account->fresh()->mobile_verified_at);
            $change('mobile', 'verify');
            $change('email', 'unverify');
            self::assertNull($account->fresh()->email_verified_at);
            self::assertNotNull($account->fresh()->mobile_verified_at);
            self::assertSame(419, $app->make(Kernel::class)->handle(Request::create('/admin/users/'.$account->id.'/verification/email/verify', 'POST'))->getStatusCode());
        });
    }
}
