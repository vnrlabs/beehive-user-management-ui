<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;
use VnrLabs\Beehive\UserManagement\UserData;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;

final class LifecycleController extends Controller
{
    public const array ABILITIES = [
        'activate' => UserPermissions::USER_ACTIVATE,
        'deactivate' => UserPermissions::USER_DEACTIVATE,
        'delete' => UserPermissions::USER_DELETE,
        'restore' => UserPermissions::USER_RESTORE,
    ];

    public static function actions(UserData $account): array
    {
        if ($account->deletedAt !== null) {
            return ['restore'];
        }

        return [$account->active ? 'deactivate' : 'activate', 'delete'];
    }

    public function confirm(UserService $users, Gate $gate, string $user, string $operation): View
    {
        $account = $this->check($users, $gate, $user, $operation);

        return view('user-management-ui::lifecycle-confirm', compact('account', 'operation'));
    }

    public function submit(Request $request, UserService $users, Gate $gate, string $user, string $operation): RedirectResponse
    {
        $this->check($users, $gate, $user, $operation);
        if ($request->request->get('confirmed') !== '1') {
            return redirect()->route('user-management-ui.users.lifecycle.confirm', compact('user', 'operation'))
                ->withErrors(['confirmed' => __('user-management-ui::users.confirm_required')]);
        }

        $account = $users->$operation($user);

        return redirect()->route('user-management-ui.users.show', ['user' => $user, 'deleted' => $account->deletedAt !== null ? '1' : null])
            ->with('user-management-ui.status', __('user-management-ui::users.lifecycle_saved'));
    }

    private function check(UserService $users, Gate $gate, string $user, string $operation): UserData
    {
        abort_unless(isset(self::ABILITIES[$operation]), 404);
        $gate->authorize(self::ABILITIES[$operation]);
        $account = $users->get($user, $operation === 'restore');
        abort_unless(in_array($operation, self::actions($account), true), 409, __('user-management-ui::users.stale_state'));

        return $account;
    }
}
