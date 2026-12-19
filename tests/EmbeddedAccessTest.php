<?php

declare(strict_types=1);
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControlUi\GrantReturn;
use VnrLabs\Beehive\UserManagement\UserPermissions;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';
require_once __DIR__.'/CompoundProvisioningTest.php';
final class EmbeddedAccessTest extends UiHostTestCase
{
    public function test_embedded_access_requires_both_reads_and_does_not_expose_unrelated_options(): void
    {
        $this->inHost(function (Application $app): void {
            $account = AccountsUiFixture::install($app, UserPermissions::USER_READ, UserPermissions::USER_UPDATE);
            config(['user-management.model' => ProvisionedAccount::class, 'auth.providers.users.model' => ProvisionedAccount::class]);
            (require getcwd().'/vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();
            $kernel = $app->make(Kernel::class);
            $path = '/admin/users/'.$account->id.'/access';
            self::assertSame(403, $kernel->handle(Request::create($path))->getStatusCode());
            $app->make(Gate::class)->define(AccessPermissions::USER_READ, static fn () => true);
            $response = $kernel->handle(Request::create($path));
            self::assertSame(200, $response->getStatusCode());
            self::assertStringContainsString('Effective grants', $response->getContent());
            self::assertStringNotContainsString('permissions_present', $response->getContent());
            self::assertStringNotContainsString('roles_present', $response->getContent());
            $app->make(Gate::class)->define(AccessPermissions::ROLE_READ, static fn () => true);
            $app->make(Gate::class)->define(AccessPermissions::USER_MANAGE_ROLES, static fn () => true);
            $role = Role::create(['name' => 'Reviewer', 'guard_name' => 'web']);
            $form = $kernel->handle(Request::create($path));
            self::assertStringContainsString('Reviewer', $form->getContent());
            $cookies = [];
            foreach ($form->headers->getCookies() as $cookie) {
                $cookies[$cookie->getName()] = $cookie->getValue();
            }
            $target = ProvisionedAccount::findOrFail($account->id);
            $action = $app->make(GrantReturn::class)->action('access-control-ui.users.roles.replace', $target, 'userManagementAccess');
            $submitted = $kernel->handle(Request::create($action, 'POST', [
                '_token' => $app['session.store']->token(), '_method' => 'PUT', 'roles_present' => '1', 'roles' => [(string) $role->id],
            ], $cookies));
            self::assertSame(302, $submitted->getStatusCode());
            self::assertStringEndsWith($path, $submitted->headers->get('Location'));
            self::assertTrue($target->fresh()->hasRole($role));
            $account->delete();
            self::assertSame(404, $kernel->handle(Request::create($path))->getStatusCode());
        });
    }
}
