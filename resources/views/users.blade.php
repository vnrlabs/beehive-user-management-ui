@extends('user-management-ui::layout')
@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.users') }}</h1>
    @can(\VnrLabs\Beehive\UserManagement\UserPermissions::USER_CREATE)
        <a class="mt-3 inline-block rounded-md bg-slate-900 px-4 py-2 text-white" href="{{ route('user-management-ui.users.create') }}">{{ __('user-management-ui::users.create') }}</a>
    @endcan
    <form method="get" action="{{ route('user-management-ui.users.index') }}" class="my-5 grid gap-3 rounded-lg border border-slate-200 bg-white p-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach (['q' => 'search', 'id' => 'text', 'created_from' => 'date', 'created_through' => 'date'] as $field => $type)
            <label class="text-sm font-medium">
                {{ __('user-management-ui::users.'.$field) }}
                <input type="{{ $type }}" name="{{ $field }}" value="{{ request()->query($field, '') }}" class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            </label>
        @endforeach
        @php
            $options = ['status' => ['active', 'inactive', 'deleted'], 'sort' => ['created_at', 'name', 'id'], 'direction' => ['asc', 'desc']];
            foreach (['email', 'mobile'] as $identifier) {
                if (in_array($identifier, $enabled, true)) $options[$identifier.'_verified'] = ['yes', 'no'];
            }
        @endphp
        @foreach ($options as $field => $choices)
            <label class="text-sm font-medium">{{ __('user-management-ui::users.'.$field) }}
                <select name="{{ $field }}" class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
                    @unless (in_array($field, ['sort', 'direction'], true))
                        <option value="">{{ __('user-management-ui::users.all') }}</option>
                    @endunless
                    @foreach ($choices as $choice)
                        <option value="{{ $choice }}" @selected(request()->query($field, in_array($field, ['sort', 'direction'], true) ? $filters->$field : '') === $choice)>{{ __('user-management-ui::users.'.$choice) }}</option>
                    @endforeach
                </select>
            </label>
        @endforeach
        <div class="self-end"><button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.search') }}</button></div>
    </form>
    @php
        $columns = array_keys(array_filter(config('user-management-ui.listing.columns')));
        $columns = array_filter($columns, fn ($column) => !in_array($column, ['username', 'email', 'mobile', 'email_verified', 'mobile_verified'], true)
            || in_array(str_replace('_verified', '', $column), $enabled, true));
    @endphp
    @if ($users->isEmpty())
        <p>{{ __('user-management-ui::users.empty') }}</p>
    @else
        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50"><tr>
                    @foreach ($columns as $column)<th scope="col" class="px-4 py-3">{{ __('user-management-ui::users.'.$column) }}</th>@endforeach
                    <th scope="col" class="px-4 py-3">{{ __('user-management-ui::users.actions') }}</th>
                </tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr>
                            @foreach ($columns as $column)
                                <td class="whitespace-nowrap px-4 py-3">
                                    {{ match ($column) {
                                        'status' => __('user-management-ui::users.'.($user->deletedAt ? 'deleted' : ($user->active ? 'active' : 'inactive'))),
                                        'created_at' => $user->createdAt,
                                        'updated_at' => $user->updatedAt,
                                        'email_verified' => __('user-management-ui::users.'.($user->emailVerifiedAt ? 'yes' : 'no')),
                                        'mobile_verified' => __('user-management-ui::users.'.($user->mobileVerifiedAt ? 'yes' : 'no')),
                                        'must_change_password' => __('user-management-ui::users.'.($user->mustChangePassword ? 'yes' : 'no')),
                                        default => $user->$column ?? '',
                                    } }}
                                </td>
                            @endforeach
                            <td class="px-4 py-3">
                                <div class="flex flex-wrap gap-2">
                                    <a class="underline" href="{{ route('user-management-ui.users.show', ['user' => $user->id, 'deleted' => $filters->deleted ? '1' : null]) }}">{{ __('user-management-ui::users.view') }}</a>
                                    @if (!$user->deletedAt)
                                        @can(\VnrLabs\Beehive\UserManagement\UserPermissions::USER_UPDATE)
                                            <a class="underline" href="{{ route('user-management-ui.users.edit', ['user' => $user->id]) }}">{{ __('user-management-ui::users.edit') }}</a>
                                        @endcan
                                        @can(\VnrLabs\Beehive\AccessControl\AccessPermissions::USER_READ)
                                            <a class="underline" href="{{ route('user-management-ui.users.access', ['user' => $user->id]) }}">{{ __('user-management-ui::users.manage_access') }}</a>
                                        @endcan
                                        @can(\VnrLabs\Beehive\UserManagement\UserPermissions::PASSWORD_RESET)
                                            <a class="underline" href="{{ route('user-management-ui.password.reset-form', ['user' => $user->id]) }}">{{ __('user-management-ui::users.reset_password') }}</a>
                                        @endcan
                                        @can(\VnrLabs\Beehive\UserManagement\UserPermissions::PASSWORD_SET_TEMPORARY)
                                            <a class="underline" href="{{ route('user-management-ui.password.temporary-form', ['user' => $user->id]) }}">{{ __('user-management-ui::users.set_temporary') }}</a>
                                        @endcan
                                    @endif
                                    @foreach (\VnrLabs\Beehive\UserManagementUi\Http\LifecycleController::actions($user) as $operation)
                                        @can(\VnrLabs\Beehive\UserManagementUi\Http\LifecycleController::ABILITIES[$operation])
                                            <a class="underline" href="{{ route('user-management-ui.users.lifecycle.confirm', ['user' => $user->id, 'operation' => $operation]) }}">{{ __('user-management-ui::users.'.$operation) }}</a>
                                        @endcan
                                    @endforeach
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    @endif
@endsection
