<?php

declare(strict_types=1);
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\PasswordService;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagementUi\CredentialResponse;
use VnrLabs\Beehive\UserManagementUi\CredentialSubmission;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class CredentialSubmissionTest extends UiHostTestCase
{
    public function test_atomic_claim_and_one_time_result_have_no_store_headers(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::PASSWORD_SET_TEMPORARY);
            $session = $app['session.store'];
            $session->start();
            $request = Request::create('/', 'POST');
            $request->setLaravelSession($session);
            $request->setUserResolver(static fn () => $app['auth']->guard()->user());
            $guard = $app->make(CredentialSubmission::class);
            $token = $guard->issue($request, 'temporary', (string) $account->id);
            $request->request->set('submission', $token);
            self::assertFalse($guard->claim($request, 'temporary', '99'));
            self::assertTrue($guard->claim($request, 'temporary', (string) $account->id));
            self::assertFalse($guard->claim($request, 'temporary', (string) $account->id));
            $result = $app->make(PasswordService::class)->setTemporaryPassword($account->id);
            $responses = $app->make(CredentialResponse::class);
            $body = $responses->show($result, '/admin/users');
            self::assertSame(200, $body->getStatusCode());
            self::assertTrue($body->headers->hasCacheControlDirective('no-store'));
            self::assertStringContainsString('Copy password', $body->getContent());
            self::assertNull($result->takeGeneratedPassword());
            self::assertSame(409, $responses->show($result, '/admin/users')->getStatusCode());
            self::assertFalse($session->has('generated_password'));
        });
    }
}
