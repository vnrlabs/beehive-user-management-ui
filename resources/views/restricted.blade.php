@extends('ui-shell::layouts.public')
@section('navigation') @endsection
@section('content')
    @php
        [$title, $help] = match ($restriction) {
            'account.inactive' => ['inactive_title', 'inactive_help'],
            'password.temporary-expired' => ['expired_title', 'expired_help'],
            default => ['restricted', 'restricted_help'],
        };
    @endphp
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.'.$title) }}</h1>
    <p class="mt-3 max-w-prose">{{ __('user-management-ui::users.'.$help) }}</p>
    @include('user-management-ui::support-links')
@endsection
