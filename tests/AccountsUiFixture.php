<?php

declare(strict_types=1);

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Auth\User;
use VnrLabs\Beehive\PlatformContracts\AuditEntry;
use VnrLabs\Beehive\PlatformContracts\AuditRecorder;
use VnrLabs\Beehive\UserManagement\LocalUser;

final class AccountsUiFixture
{
    public static function install(Application $app, string ...$grants): LocalUser
    {
        $app['config']->set(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        (require dirname((new ReflectionClass(LocalUser::class))->getFileName(), 2).'/database/migrations/2026_12_12_000000_create_local_users.php')->up();
        $account = (new LocalUser)->forceFill(['name' => 'Fixture account', 'email' => 'member@example.test']);
        $account->saveOrFail();
        $app['auth']->guard()->setUser((new User)->forceFill(['id' => 99]));
        foreach ($grants as $grant) {
            $app->make(Gate::class)->define($grant, static fn (User $actor): bool => true);
        }
        $app->instance(AuditRecorder::class, new class implements AuditRecorder
        {
            public function record(AuditEntry $entry): void {}
        });
        $app['router']->getRoutes()->refreshNameLookups();

        return $account;
    }
}
