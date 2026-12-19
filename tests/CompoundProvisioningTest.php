<?php

declare(strict_types=1);
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\UserManagement\CreateUserData;
use VnrLabs\Beehive\UserManagement\LocalUser;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagementUi\AccountProvisioning;

require_once __DIR__.'/UiHostTestCase.php';
require_once __DIR__.'/AccountsUiFixture.php';

final class CompoundProvisioningTest extends UiHostTestCase
{
    public function test_invalid_role_rolls_back_and_generated_credential_is_available_after_commit(): void
    {
        $this->inHost(function (Application $app): void {
            AccountsUiFixture::install($app, UserPermissions::USER_CREATE, UserPermissions::PASSWORD_SET_TEMPORARY, AccessPermissions::ROLE_READ, AccessPermissions::USER_MANAGE_ROLES);
            config(['user-management.model' => ProvisionedAccount::class, 'auth.providers.users.model' => ProvisionedAccount::class]);
            (require getcwd().'/vendor/spatie/laravel-permission/database/migrations/create_permission_tables.php.stub')->up();
            $role = Role::create(['name' => 'Reviewer', 'guard_name' => 'web']);
            $workflow = $app->make(AccountProvisioning::class);
            try {
                $workflow->create(new CreateUserData('Invalid'), [999], true, null);
                self::fail('Invalid authorized role input must roll back the creation.');
            } catch (InvalidArgumentException) {
                self::assertSame(1, LocalUser::count());
            }
            [$account, $result] = $workflow->create(new CreateUserData('Provisioned'), [$role->id], true, null);
            $stored = ProvisionedAccount::findOrFail($account->id);
            self::assertTrue($stored->hasRole($role));
            self::assertTrue($stored->must_change_password);
            self::assertTrue($app['hash']->check($result->takeGeneratedPassword(), $stored->password));
            self::assertNull($result->takeGeneratedPassword());
            $app->make(Gate::class)->define(UserPermissions::PASSWORD_SET_TEMPORARY, static fn () => false);
            $this->expectException(AuthorizationException::class);
            $workflow->create(new CreateUserData('Denied'), [], true, null);
        });
    }
}

final class ProvisionedAccount extends LocalUser implements Authorizable
{
    use HasRoles;
    use Illuminate\Foundation\Auth\Access\Authorizable;
}
