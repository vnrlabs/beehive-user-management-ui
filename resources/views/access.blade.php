@extends('user-management-ui::layout')
@section('content')
    <a class="underline" href="{{ route('user-management-ui.users.show', ['user' => $account->getAuthIdentifier()]) }}">{{ __('user-management-ui::users.view') }}</a>
    <h1 class="mt-3 text-2xl font-semibold">{{ __('user-management-ui::users.manage_access') }}</h1>
    <div class="mt-5 space-y-7">
        <x-access-control-ui::user-roles :account="$account" return-destination="userManagementAccess" />
        <x-access-control-ui::user-direct-permissions :account="$account" return-destination="userManagementAccess" />
        <x-access-control-ui::user-effective-permissions :account="$account" />
    </div>
@endsection
