<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;
use VnrLabs\Beehive\UserManagement\UserData;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\Identifiers;

final class VerificationController extends Controller
{
    public const array ABILITIES = ['email' => UserPermissions::USER_VERIFY_EMAIL, 'mobile' => UserPermissions::USER_VERIFY_MOBILE];

    public function confirm(UserService $users, Gate $gate, Identifiers $identifiers, string $user, string $identifier, string $intent): View
    {
        $account = $this->authorizeTarget($users, $gate, $identifiers, $user, $identifier, $intent);

        return view('user-management-ui::verification-confirm', compact('account', 'identifier', 'intent'));
    }

    public function submit(Request $request, UserService $users, Gate $gate, Identifiers $identifiers, string $user, string $identifier, string $intent): RedirectResponse
    {
        $this->authorizeTarget($users, $gate, $identifiers, $user, $identifier, $intent);
        if (($request->request->all()['confirmed'] ?? null) !== '1') {
            return redirect()->route('user-management-ui.users.verify.confirm', compact('user', 'identifier', 'intent'))
                ->withErrors(['confirmed' => __('user-management-ui::users.confirm_required')]);
        }
        $destination = redirect()->route('user-management-ui.users.show', ['user' => $user]);
        try {
            $operation = $intent.ucfirst($identifier);
            $users->$operation($user);
        } catch (InvalidArgumentException $failure) {
            if ($failure->getMessage() !== 'user-management::users.identifier_missing') {
                throw $failure;
            }

            return $destination->withErrors(['verification' => __($failure->getMessage())]);
        }

        return $destination->with('user-management-ui.status', __('user-management-ui::users.verification_saved'));
    }

    private function authorizeTarget(UserService $users, Gate $gate, Identifiers $identifiers, string $user, string $identifier, string $intent): UserData
    {
        abort_unless(isset(self::ABILITIES[$identifier]) && in_array($identifier, $identifiers->configuration()['enabled'], true)
            && in_array($intent, ['verify', 'unverify'], true), 404);
        $gate->authorize(self::ABILITIES[$identifier]);
        $account = $users->get($user);
        $verified = $account->{($identifier.'VerifiedAt')} !== null;
        abort_unless($account->$identifier !== null && $verified === ($intent === 'unverify'), 409, __('user-management-ui::users.stale_state'));

        return $account;
    }
}
