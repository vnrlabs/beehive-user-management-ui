<?php

declare(strict_types=1);
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\PasswordService;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\CredentialResponse;
use VnrLabs\Beehive\UserManagementUi\CredentialSubmission;
use VnrLabs\Beehive\UserManagementUi\Http\PasswordController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class TemporaryPasswordFlowTest extends UiHostTestCase
{
    public function test_generated_form_submission_is_not_replayed(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, UserPermissions::PASSWORD_SET_TEMPORARY);
            $app['session.store']->start();
            $guard = $app->make(CredentialSubmission::class);
            $request = Request::create('/', 'POST', ['credential_mode' => 'generated', 'require_change' => '0']);
            $request->setLaravelSession($app['session.store']);
            $request->setUserResolver(static fn () => $app['auth']->guard()->user());
            $request->request->set('submission', $guard->issue($request, 'temporary', (string) $account->id));
            $controller = $app->make(PasswordController::class);
            $send = static fn () => $controller->temporary($request, $app->make(UserService::class), $app->make(PasswordService::class), $app->make(Gate::class), $guard, $app->make(CredentialResponse::class), (string) $account->id);
            $response = $send();
            self::assertSame(200, $response->getStatusCode());
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            $hash = $account->fresh()->password;
            self::assertNotNull($hash);
            self::assertFalse($account->fresh()->must_change_password);
            self::assertSame(409, $send()->getStatusCode());
            self::assertSame($hash, $account->fresh()->password);
        });
    }
}
