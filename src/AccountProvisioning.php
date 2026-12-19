<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;
use LogicException;
use SensitiveParameter;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\UserAccessService;
use VnrLabs\Beehive\UserManagement\CreateUserData;
use VnrLabs\Beehive\UserManagement\PasswordService;
use VnrLabs\Beehive\UserManagement\TemporaryPasswordResult;
use VnrLabs\Beehive\UserManagement\UserData;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;

final readonly class AccountProvisioning
{
    public function __construct(private UserService $users, private UserAccessService $access, private PasswordService $passwords, private Gate $gate) {}

    /** @return array{0: UserData, 1: ?TemporaryPasswordResult} */
    public function create(CreateUserData $input, array $roles, bool $temporary, #[SensitiveParameter] ?string $password): array
    {
        if ($roles === [] && ! $temporary) {
            return [$this->users->create($input), null];
        }
        if ($roles !== []) {
            $this->gate->authorize(AccessPermissions::ROLE_READ);
            $this->gate->authorize(AccessPermissions::USER_MANAGE_ROLES);
        }
        if ($temporary) {
            $this->gate->authorize(UserPermissions::PASSWORD_SET_TEMPORARY);
        }

        $class = config('user-management.model');
        if (! is_string($class) || ! is_subclass_of($class, Model::class)) {
            throw new LogicException('user-management::users.invalid_model');
        }
        $model = new $class;

        return $model->getConnection()->transaction(function () use ($input, $roles, $temporary, $password, $model): array {
            $account = $this->users->create($input);
            if ($roles !== []) {
                // The new row is resolved through the host model; the owning grant service rechecks its scope and connection.
                $this->access->assignRoles($model->newQuery()->findOrFail($account->id), $roles);
            }

            return [$account, $temporary ? $this->passwords->setTemporaryPassword($account->id, $password) : null];
        });
    }
}
