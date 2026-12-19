<?php

declare(strict_types=1);
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagementUi\Http\RestrictedController;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class RemediationViewTest extends UiHostTestCase
{
    public function test_restriction_views_disclose_no_facts_on_direct_visit_and_remediation_requires_grant(): void
    {
        $this->inHost(function (Application $app): void {
            $router = $app['router'];
            $router->get('/login', static fn () => 'sign-in')->name('login');
            $router->post('/logout', static fn () => 'signed out')->name('logout');
            $router->getRoutes()->refreshNameLookups();
            $kernel = $app->make(Kernel::class);
            $guest = $kernel->handle(Request::create('/admin/users/restricted/inactive'));
            self::assertSame(403, $guest->getStatusCode());
            self::assertStringContainsString('Return to sign-in', $guest->getContent());
            self::assertStringNotContainsString('Account inactive', $guest->getContent());
            AccountsUiFixture::install($app, UserPermissions::PASSWORD_CHANGE);
            config(['user-management-ui.support.email' => 'support@example.test']);
            $request = Request::create('/');
            $request->setLaravelSession($app['session.store']);
            $request->setUserResolver(static fn () => $app['auth']->guard()->user());
            $app['session.store']->put('user-management-ui.restriction', 'password.temporary-expired');
            $expired = $app->make(RestrictedController::class)->expired($request);
            self::assertStringContainsString('Temporary password expired', $expired->getContent());
            self::assertStringContainsString('mailto:support@example.test', $expired->getContent());
            self::assertStringContainsString('method="post" action="/logout"', $expired->getContent());
            self::assertStringNotContainsString('data-ui-shell-area="admin"', $expired->getContent());
            $change = $kernel->handle(Request::create('/admin/users/my-account/password'));
            self::assertSame(200, $change->getStatusCode());
            self::assertStringContainsString('name="current_password"', $change->getContent());
            self::assertStringNotContainsString('data-ui-shell-area="admin"', $change->getContent());
        });
    }
}
