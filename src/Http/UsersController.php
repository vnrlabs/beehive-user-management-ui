<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use InvalidArgumentException;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\UserAccessService;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\AccountBinding;
use VnrLabs\Beehive\UserManagementUi\AccountFilters;
use VnrLabs\Beehive\UserManagementUi\Identifiers;

final class UsersController extends Controller
{
    public function index(Request $request, UserService $users, Gate $gate, Identifiers $identifiers): View
    {
        $gate->authorize(UserPermissions::USER_READ);
        try {
            $filters = AccountFilters::fromRequest($request);
        } catch (InvalidArgumentException) {
            abort(422, __('user-management-ui::users.invalid_filters'));
        }

        $results = $users->list($filters)->appends($request->only(['q', 'id', 'status', 'email_verified', 'mobile_verified', 'created_from', 'created_through', 'sort', 'direction']));
        $enabled = $identifiers->configuration()['enabled'];

        return view('user-management-ui::users', ['users' => $results, 'enabled' => $enabled, 'filters' => $filters]);
    }

    public function show(Request $request, UserService $users, string $user): View
    {
        return view('user-management-ui::details', ['account' => $users->get($user, $request->boolean('deleted'))]);
    }

    public function access(Gate $gate, AccountBinding $accounts, UserAccessService $access, string $user): View
    {
        $gate->authorize(AccessPermissions::USER_READ);
        $account = $accounts($user);
        try {
            $access->roles($account);
        } catch (InvalidArgumentException $failure) {
            if (! in_array($failure->getMessage(), ['access-control::access.invalid_target', 'access-control::access.target_guard'], true)) {
                throw $failure;
            }

            abort(404);
        }

        return view('user-management-ui::access', compact('account'));
    }
}
