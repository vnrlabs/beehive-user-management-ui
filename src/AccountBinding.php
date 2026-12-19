<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use VnrLabs\Beehive\UserManagement\UserService;

final readonly class AccountBinding
{
    public function __construct(private UserService $users) {}

    public function __invoke(string $id): Model&Authenticatable
    {
        $authorized = $this->users->get($id);
        $class = config('user-management.model');
        $account = (new $class)->newQuery()->findOrFail($authorized->id);
        abort_unless($account instanceof Authenticatable, 404);

        return $account;
    }
}
