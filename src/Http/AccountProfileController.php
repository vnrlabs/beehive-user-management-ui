<?php

declare(strict_types=1);

namespace VnrLabs\Beehive\UserManagementUi\Http;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use VnrLabs\Beehive\AccessControl\AccessPermissions;
use VnrLabs\Beehive\AccessControl\RoleService;
use VnrLabs\Beehive\AccessControlUi\SelectionInput;
use VnrLabs\Beehive\PlatformFoundation\Http\Controllers\Controller;
use VnrLabs\Beehive\UserManagement\CreateUserData;
use VnrLabs\Beehive\UserManagement\IdentifierConflict;
use VnrLabs\Beehive\UserManagement\UpdateUserData;
use VnrLabs\Beehive\UserManagement\UserPermissions;
use VnrLabs\Beehive\UserManagement\UserService;
use VnrLabs\Beehive\UserManagementUi\AccountProvisioning;
use VnrLabs\Beehive\UserManagementUi\CredentialResponse;
use VnrLabs\Beehive\UserManagementUi\CredentialSubmission;
use VnrLabs\Beehive\UserManagementUi\Identifiers;
use VnrLabs\Beehive\UserManagementUi\ProfileInput;

final class AccountProfileController extends Controller
{
    public function __construct(private AccountProvisioning $provisioning, private CredentialSubmission $submissions, private CredentialResponse $responses) {}

    public function create(Request $request, Gate $gate, Identifiers $identifiers, RoleService $roles): View
    {
        $gate->authorize(UserPermissions::USER_CREATE);

        $canAssign = $gate->allows(AccessPermissions::ROLE_READ) && $gate->allows(AccessPermissions::USER_MANAGE_ROLES);
        $temporary = $gate->allows(UserPermissions::PASSWORD_SET_TEMPORARY);

        return view('user-management-ui::profile-form', [
            'account' => null,
            'identifiers' => $identifiers->configuration(),
            'roles' => $canAssign ? $roles->list() : [],
            'temporary' => $temporary,
            'submission' => $temporary ? $this->submissions->issue($request, 'create') : null,
        ]);
    }

    public function store(Request $request, UserService $users, Gate $gate, ProfileInput $inputs): RedirectResponse|Response
    {
        $gate->authorize(UserPermissions::USER_CREATE);
        $data = $request->request->all();
        $form = redirect()->route('user-management-ui.users.create');
        try {
            $fields = $inputs->fields($data);
            $mode = $data['credential_mode'] ?? 'none';
            $active = $data['active'] ?? '1';
            if (! in_array($mode, ['none', 'permanent', 'temporary', 'generated'], true) || ! in_array($active, ['0', '1'], true)) {
                throw ValidationException::withMessages(['credential_mode' => __('user-management-ui::users.invalid_field')]);
            }
            $password = null;
            if (in_array($mode, ['permanent', 'temporary'], true)) {
                $password = $data['password'] ?? null;
                if (! is_string($password) || $password === '' || $password !== ($data['password_confirmation'] ?? null)) {
                    throw ValidationException::withMessages(['password' => __('user-management-ui::users.confirmation')]);
                }
            }
            $roles = array_key_exists('roles_present', $data) || array_key_exists('roles', $data) ? SelectionInput::roles($request) : [];
            $temporary = in_array($mode, ['temporary', 'generated'], true);
            if ($temporary) {
                $gate->authorize(UserPermissions::PASSWORD_SET_TEMPORARY);
                if (! $this->submissions->claim($request, 'create')) {
                    return $this->responses->unavailable(route('user-management-ui.users.create'));
                }
            }
            [$account, $result] = $this->provisioning->create(
                new CreateUserData($fields['name'], $fields['username'] ?? null, $fields['email'] ?? null, $fields['mobile'] ?? null, $active === '1', $mode === 'permanent' ? $password : null),
                $roles, $temporary, $password,
            );
        } catch (ValidationException $failure) {
            return $form->withErrors($failure->errors())->withInput(ProfileInput::old($data));
        } catch (IdentifierConflict|InvalidArgumentException $failure) {
            return $this->invalid($form, $failure, $data);
        }

        $response = $gate->allows(UserPermissions::USER_READ)
            ? redirect()->route('user-management-ui.users.show', ['user' => $account->id])
            : $form;

        if ($mode === 'generated') {
            return $this->responses->show($result, $response->getTargetUrl());
        }

        return $response->with('user-management-ui.status', __('user-management-ui::users.created'));
    }

    public function edit(UserService $users, Gate $gate, Identifiers $identifiers, string $user): View
    {
        $gate->authorize(UserPermissions::USER_UPDATE);

        return view('user-management-ui::profile-form', ['account' => $users->get($user), 'identifiers' => $identifiers->configuration()]);
    }

    public function update(Request $request, UserService $users, Gate $gate, ProfileInput $inputs, string $user): RedirectResponse
    {
        $gate->authorize(UserPermissions::USER_UPDATE);
        $account = $users->get($user);
        $data = $request->request->all();
        $form = redirect()->route('user-management-ui.users.edit', ['user' => $user]);
        try {
            $users->update($user, new UpdateUserData(...$inputs->fields($data, $account)));
        } catch (ValidationException $failure) {
            return $form->withErrors($failure->errors())->withInput(ProfileInput::old($data));
        } catch (IdentifierConflict|InvalidArgumentException $failure) {
            return $this->invalid($form, $failure, $data);
        }

        return redirect()->route('user-management-ui.users.show', ['user' => $user])
            ->with('user-management-ui.status', __('user-management-ui::users.updated'));
    }

    private function invalid(RedirectResponse $form, IdentifierConflict|InvalidArgumentException $failure, array $data): RedirectResponse
    {
        $key = $failure->getMessage();
        $field = match ($key) {
            'user-management::users.invalid_name' => 'name',
            'user-management::users.invalid_email' => 'email',
            'user-management::users.invalid_mobile' => 'mobile',
            'user-management::users.invalid_username' => 'username',
            'user-management::users.password_policy' => 'password',
            'user-management::users.identifier_conflict' => 'profile',
            'access-control-ui::access.invalid_selection', 'access-control::access.role_not_found' => 'roles',
            default => null,
        };
        if ($field === null) {
            throw $failure;
        }

        return $form->withErrors([$field => __($key)])->withInput(ProfileInput::old($data));
    }
}
