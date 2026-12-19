@extends('user-management-ui::layout')
@section('content')
    @php
        $slotArguments = new \VnrLabs\Beehive\PlatformHookContracts\HookArguments(['userId' => $account->id]);
    @endphp
    <x-ui-shell::ui-slot name="user-management-ui.user.details.before" :arguments="$slotArguments" />
    <h1 class="text-2xl font-semibold">{{ $account->name }}</h1>
    @if (!$account->deletedAt)
        @can(\VnrLabs\Beehive\UserManagement\UserPermissions::USER_UPDATE)
            <a class="mt-3 inline-block underline" href="{{ route('user-management-ui.users.edit', ['user' => $account->id]) }}">{{ __('user-management-ui::users.edit') }}</a>
        @endcan
    @endif
    @if (!$account->deletedAt)
        @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::USER_READ)
            <a class="ml-3 underline" href="{{ route('user-management-ui.users.access', ['user' => $account->id]) }}">{{ __('user-management-ui::users.manage_access') }}</a>
        @endcan
    @endif
    @if (!$account->deletedAt)
        @can(\VnrLabs\Beehive\UserManagement\UserPermissions::PASSWORD_RESET)
            <a class="ml-3 underline" href="{{ route('user-management-ui.password.reset-form', ['user' => $account->id]) }}">{{ __('user-management-ui::users.reset_password') }}</a>
        @endcan
    @endif
    @if (!$account->deletedAt)
        @can(\VnrLabs\Beehive\UserManagement\UserPermissions::PASSWORD_SET_TEMPORARY)
            <a class="ml-3 underline" href="{{ route('user-management-ui.password.temporary-form', ['user' => $account->id]) }}">{{ __('user-management-ui::users.set_temporary') }}</a>
        @endcan
    @endif
    <x-ui-shell::ui-slot name="user-management-ui.user.details.actions" :arguments="$slotArguments" />
    <p class="mt-3 text-sm">{{ __('user-management-ui::users.'.($account->deletedAt ? 'deleted' : ($account->active ? 'active' : 'inactive'))) }}</p>
    @foreach (\VnrLabs\Beehive\UserManagementUi\Http\LifecycleController::actions($account) as $operation)
        @can(\VnrLabs\Beehive\UserManagementUi\Http\LifecycleController::ABILITIES[$operation])
            <a class="mr-3 mt-3 inline-block underline" href="{{ route('user-management-ui.users.lifecycle.confirm', ['user' => $account->id, 'operation' => $operation]) }}">{{ __('user-management-ui::users.'.$operation) }}</a>
        @endcan
    @endforeach
    @inject('identifierSettings', 'VnrLabs\Beehive\UserManagementUi\Identifiers')
    @error('verification')<p role="alert" class="mt-3 text-red-800">{{ $message }}</p>@enderror
    <dl class="mt-5 space-y-3">
        @foreach ($identifierSettings->configuration()['enabled'] as $identifier)
            @php
                $value = $account->$identifier;
                $verifiedAt = $account->{($identifier.'VerifiedAt')} ?? null;
                $ability = \VnrLabs\Beehive\UserManagementUi\Http\VerificationController::ABILITIES[$identifier] ?? null;
                $intent = $verifiedAt ? 'unverify' : 'verify';
            @endphp
            <div>
                <dt class="font-medium">{{ __('user-management-ui::users.'.$identifier) }}</dt>
                <dd>{{ $value ?? '—' }}
                    @if ($ability && $value)
                        <span class="text-sm text-slate-600">{{ $verifiedAt ?: __('user-management-ui::users.unverified') }}</span>
                        @if (!$account->deletedAt)
                            @can($ability)
                                <a class="ml-2 underline" href="{{ route('user-management-ui.users.verify.confirm', ['user' => $account->id, 'identifier' => $identifier, 'intent' => $intent]) }}">{{ __('user-management-ui::users.'.$intent) }}</a>
                            @endcan
                        @endif
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
    <x-ui-shell::ui-slot name="user-management-ui.user.details.after" :arguments="$slotArguments" />
@endsection
