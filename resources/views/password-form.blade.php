@extends('user-management-ui::layout')
@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.'.($mode === 'reset' ? 'reset_password' : 'set_temporary')) }}</h1>
    <p class="mt-2">{{ $account->name }}</p>
    <form method="post" action="{{ route('user-management-ui.password.'.$mode, ['user' => $account->id]) }}" class="mt-5 max-w-md space-y-4">
        @csrf
        @if ($mode === 'temporary')
            <input type="hidden" name="submission" value="{{ $submission }}">
            <label class="block">{{ __('user-management-ui::users.credential_mode') }}
                <select name="credential_mode" class="ml-2 rounded-md border border-slate-400 px-2 py-1">
                    <option value="temporary">{{ __('user-management-ui::users.credential_temporary') }}</option>
                    <option value="generated">{{ __('user-management-ui::users.credential_generated') }}</option>
                </select>
            </label>
            <label class="block">{{ __('user-management-ui::users.must_change_password') }}
                <select name="require_change" class="ml-2 rounded-md border border-slate-400 px-2 py-1">
                    <option value="">{{ __('user-management-ui::users.use_default') }}</option>
                    <option value="1">{{ __('user-management-ui::users.yes') }}</option>
                    <option value="0">{{ __('user-management-ui::users.no') }}</option>
                </select>
            </label>
        @endif
        @error('password')<p role="alert" class="text-red-800">{{ $message }}</p>@enderror
        @foreach (['password', 'password_confirmation'] as $field)
            <label class="block font-medium">{{ __('user-management-ui::users.'.$field) }}
                <input type="password" name="{{ $field }}" autocomplete="new-password" @required($mode === 'reset') class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            </label>
        @endforeach
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.save') }}</button>
    </form>
@endsection
