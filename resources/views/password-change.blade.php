@extends('ui-shell::layouts.public')
@section('navigation') @endsection
@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.change_password') }}</h1>
    @if (session()->has('user-management-ui.status'))
        <p class="mt-2" role="status">{{ session('user-management-ui.status') }}</p>
    @endif
    @if (session('user-management-ui.restriction') === 'password.change-required')
        <p class="mt-2">{{ __('user-management-ui::users.change_required_help') }}</p>
    @endif
    <form method="post" action="{{ route('user-management-ui.password.change.submit') }}" class="mt-5 max-w-md space-y-4">
        @csrf
        @foreach (['current_password', 'password', 'password_confirmation'] as $field)
            <label class="block font-medium">{{ __('user-management-ui::users.'.$field) }}
                <input type="password" name="{{ $field }}" autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" required class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            </label>
            @error($field)<p role="alert" class="text-red-800">{{ $message }}</p>@enderror
        @endforeach
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.save') }}</button>
    </form>
    @include('user-management-ui::support-links', ['authenticated' => true])
@endsection
