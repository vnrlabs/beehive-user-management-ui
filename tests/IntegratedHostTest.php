<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use VnrLabs\Beehive\PlatformHookContracts\HookArguments;
use VnrLabs\Beehive\PlatformHookContracts\HookContext;
use VnrLabs\Beehive\PlatformHookContracts\HookDispatcher;
use VnrLabs\Beehive\UiShell\UiSection;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class IntegratedHostTest extends UiHostTestCase
{
    public function test_optional_authorized_details_sections_and_verification_confirmation(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, UserPermissions::USER_VERIFY_EMAIL);
            $app['view']->addNamespace('fixture', __DIR__.'/Fixtures');
            $app->instance(HookDispatcher::class, new class implements HookDispatcher
            {
                public function doAction(string $name, ?HookArguments $arguments = null, ?HookContext $context = null): void {}

                public function applyFilters(string $name, mixed $value, ?HookArguments $arguments = null, ?HookContext $context = null): mixed
                {
                    return $name === 'user-management-ui.user.details.actions'
                        ? [new UiSection('fixture::details-note', ['text' => 'Optional item '.$arguments->get('userId')], 'fixture.view-note')]
                        : $value;
                }
            });
            $kernel = $app->make(Kernel::class);
            $path = '/admin/users/'.$account->id;
            self::assertStringNotContainsString('data-fixture-details', $kernel->handle(Request::create($path))->getContent());
            $app->make(Gate::class)->define('fixture.view-note', static fn () => true);
            $html = $kernel->handle(Request::create($path))->getContent();
            self::assertStringContainsString('Optional item '.$account->id, $html);
            self::assertStringContainsString('/verification/email/verify', $html);
            $confirm = $kernel->handle(Request::create($path.'/verification/email/verify'));
            self::assertSame(200, $confirm->getStatusCode());
            self::assertStringContainsString('name="confirmed"', $confirm->getContent());
            self::assertNull($account->fresh()->email_verified_at);
            $app->offsetUnset(HookDispatcher::class);
            self::assertStringNotContainsString('data-fixture-details', $kernel->handle(Request::create($path))->getContent());
        });
    }
}
