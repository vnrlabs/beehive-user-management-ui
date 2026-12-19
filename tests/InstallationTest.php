<?php

declare(strict_types=1);
use Composer\InstalledVersions;
use Illuminate\Foundation\Application;
use VnrLabs\Beehive\UserManagementUi\BrowserRoutes;
use VnrLabs\Beehive\UserManagementUi\Identifiers;

require_once __DIR__.'/UiHostTestCase.php';

final class InstallationTest extends UiHostTestCase
{
    public function test_package_discovers_in_a_clean_host_and_validates_identifier_configuration(): void
    {
        $this->inHost(function (Application $app): void {
            self::assertTrue(InstalledVersions::isInstalled('vnrlabs/access-control-ui'));
            foreach (['identity-ui', 'user-management-api', 'platform-audit-ui'] as $optional) {
                self::assertFalse(InstalledVersions::isInstalled('vnrlabs/'.$optional));
            }
            self::assertTrue($app['view']->exists('user-management-ui::layout'));
            self::assertSame('Users', __('user-management-ui::users.users'));
            $identifiers = $app->make(Identifiers::class);
            self::assertSame(['email'], $identifiers->configuration()['required']);
            self::assertSame(['email', 'username'], $identifiers->configuration()['enabled']);
            config(['user-management-ui.prefix' => 'staff', 'user-management-ui.middleware' => ['fixture-scope']]);
            self::assertSame('staff', config('user-management-ui.prefix'));
            self::assertSame(['web', 'auth', 'fixture-scope'], BrowserRoutes::middleware());
            config(['user-management-ui.identifiers' => ['enabled' => ['email', 'mobile'], 'required' => [], 'alternatives' => [['email', 'mobile']]]]);
            self::assertSame([['email', 'mobile']], $identifiers->configuration()['alternatives']);
            config(['user-management-ui.identifiers.required' => ['username']]);
            $this->expectExceptionMessage('user-management-ui::users.invalid_identifiers');
            $identifiers->configuration();
        });
    }
}
