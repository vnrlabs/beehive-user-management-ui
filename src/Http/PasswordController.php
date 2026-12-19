<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Exceptions\UrlGenerationException;
use Illuminate\Support\Facades\Route;
use InvalidArgumentException;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;
use VnrLabs\Beehive\UserManagement\PasswordService;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\CredentialResponse;
use VnrLabs\Beehive\UserManagementUi\CredentialSubmission;

final class PasswordController extends Controller
{
    public function resetForm(UserService $users, Gate $gate, string $user): View
    {
        $gate->authorize(UserPermissions::PASSWORD_RESET);

        return view('user-management-ui::password-form', ['account' => $users->get($user), 'mode' => 'reset']);
    }

    public function reset(Request $request, UserService $users, PasswordService $passwords, Gate $gate, string $user): RedirectResponse
    {
        $gate->authorize(UserPermissions::PASSWORD_RESET);
        $users->get($user);
        $form = redirect()->route('user-management-ui.password.reset-form', ['user' => $user]);
        $password = $this->confirmed($request);
        if ($password === null) {
            return $form->withErrors(['password' => __('user-management-ui::users.confirmation')]);
        }
        try {
            $passwords->resetPassword($user, $password);
        } catch (InvalidArgumentException $failure) {
            return $this->passwordError($form, $failure);
        }

        return redirect()->route('user-management-ui.users.show', ['user' => $user])
            ->with('user-management-ui.status', __('user-management-ui::users.password_saved'));
    }

    public function temporaryForm(Request $request, UserService $users, Gate $gate, CredentialSubmission $submissions, string $user): View
    {
        $gate->authorize(UserPermissions::PASSWORD_SET_TEMPORARY);
        $account = $users->get($user);

        return view('user-management-ui::password-form', [
            'account' => $account, 'mode' => 'temporary', 'submission' => $submissions->issue($request, 'temporary', (string) $account->id),
        ]);
    }

    public function temporary(Request $request, UserService $users, PasswordService $passwords, Gate $gate, CredentialSubmission $submissions, CredentialResponse $responses, string $user): RedirectResponse|Response
    {
        $gate->authorize(UserPermissions::PASSWORD_SET_TEMPORARY);
        $account = $users->get($user);
        $form = redirect()->route('user-management-ui.password.temporary-form', ['user' => $user]);
        $destination = route('user-management-ui.users.show', ['user' => $user]);
        $body = $request->request->all();
        $mode = $body['credential_mode'] ?? null;
        $override = $body['require_change'] ?? '';
        if (! in_array($mode, ['temporary', 'generated'], true) || ! in_array($override, ['', '1', '0'], true)) {
            return $form->withErrors(['password' => __('user-management-ui::users.invalid_field')]);
        }
        $password = $mode === 'generated' ? null : $this->confirmed($request);
        if ($mode === 'temporary' && $password === null) {
            return $form->withErrors(['password' => __('user-management-ui::users.confirmation')]);
        }
        if (! $submissions->claim($request, 'temporary', (string) $account->id)) {
            return $responses->unavailable($form->getTargetUrl());
        }

        try {
            $result = $passwords->setTemporaryPassword($user, $password, $override === '' ? null : $override === '1');
        } catch (InvalidArgumentException $failure) {
            return $this->passwordError($form, $failure);
        }

        return $mode === 'generated' ? $responses->show($result, $destination)
            : redirect()->to($destination)->with('user-management-ui.status', __('user-management-ui::users.password_saved'));
    }

    public function changeForm(Gate $gate): View
    {
        $gate->authorize(UserPermissions::PASSWORD_CHANGE);

        return view('user-management-ui::password-change');
    }

    public function change(Request $request, PasswordService $passwords, Gate $gate): RedirectResponse
    {
        $gate->authorize(UserPermissions::PASSWORD_CHANGE);
        $form = redirect()->route('user-management-ui.password.change');
        $current = $request->request->all()['current_password'] ?? null;
        $password = $this->confirmed($request);
        if (! is_string($current) || $current === '') {
            return $form->withErrors(['current_password' => __('user-management::users.current_password_invalid')]);
        }
        if ($password === null) {
            return $form->withErrors(['password' => __('user-management-ui::users.confirmation')]);
        }
        try {
            $passwords->changePassword($current, $password);
        } catch (InvalidArgumentException $failure) {
            if ($failure->getMessage() === 'user-management::users.current_password_invalid') {
                return $form->withErrors(['current_password' => __($failure->getMessage())]);
            }

            return $this->passwordError($form, $failure);
        }

        $name = config('user-management-ui.redirects.after_password_change');
        if (is_string($name) && Route::has($name)) {
            try {
                $form = redirect()->to(route($name, absolute: false));
            } catch (UrlGenerationException) {
                // A host route requiring parameters cannot be used here.
            }
        }

        return $form->with('user-management-ui.status', __('user-management-ui::users.password_saved'));
    }

    private function confirmed(Request $request): ?string
    {
        $data = $request->request->all();
        $password = $data['password'] ?? null;

        return is_string($password) && $password !== '' && $password === ($data['password_confirmation'] ?? null) ? $password : null;
    }

    private function passwordError(RedirectResponse $form, InvalidArgumentException $failure): RedirectResponse
    {
        if ($failure->getMessage() !== 'user-management::users.password_policy') {
            throw $failure;
        }

        return $form->withErrors(['password' => __($failure->getMessage())]);
    }
}
