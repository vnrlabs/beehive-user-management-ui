<?php

declare(strict_types=1);
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\PlatformFoundation\Exceptions\ProblemMappingRegistry;
use VnrLabs\Beehive\UserManagementUi\BrowserRestrictionRenderer;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
final class RestrictionRendererTest extends UiHostTestCase
{
    public function test_recognized_browser_denials_use_only_safe_host_destinations(): void
    {
        $this->inHost(function (Application $app): void {
            $renderer = $app->make(BrowserRestrictionRenderer::class);
            $app->make(ExceptionHandler::class)->renderable(static fn (Throwable $error, Request $request) => $renderer->render($error, $request));
            $registry = $app->make(ProblemMappingRegistry::class);
            $registry->registerRestriction('account.inactive', 'user-management-ui::users.restricted');
            $app['router']->get('/login', static fn () => 'login')->name('login');
            $deny = static fn () => Response::deny('private policy message', 'account.inactive')->authorize();
            $app['router']->get('/fixture/denied', $deny)->middleware('web');
            $app['router']->get('/fixture/support', $deny)->middleware('web')->name('fixture.support');
            $app['router']->getRoutes()->refreshNameLookups();
            // The reason codes contain dots and must be configured as literal keys.
            config(['user-management-ui.restrictions.routes' => ['account.inactive' => 'fixture.support']]);
            $kernel = $app->make(Kernel::class);
            $guest = $kernel->handle(Request::create('/fixture/denied'));
            self::assertSame(403, $guest->getStatusCode());
            self::assertStringContainsString('Return to sign-in', $guest->getContent());
            self::assertStringNotContainsString('private policy message', $guest->getContent());
            AccountsUiFixture::install($app);
            $member = $kernel->handle(Request::create('/fixture/denied'));
            self::assertSame(302, $member->getStatusCode());
            self::assertStringEndsWith('/fixture/support', $member->headers->get('Location'));
            self::assertSame(403, $kernel->handle(Request::create('/fixture/support'))->getStatusCode());
            $json = Request::create('/api/check', server: ['HTTP_ACCEPT' => 'application/json']);
            self::assertNull($renderer->render(new AuthorizationException, $json));
            self::assertNull($renderer->render(new AuthorizationException, Request::create('/unknown')));
        });
    }
}
