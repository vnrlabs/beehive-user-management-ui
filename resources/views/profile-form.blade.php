@extends('user-management-ui::layout')
@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.'.($account ? 'edit' : 'create')) }}</h1>
    <form method="post" action="{{ $account ? route('user-management-ui.users.update', ['user' => $account->id]) : route('user-management-ui.users.store') }}" class="mt-5 max-w-xl space-y-4">
        @csrf
        @if ($account) @method('PATCH') @endif
        @foreach ($errors->all() as $message)<p role="alert" class="text-sm text-red-800">{{ $message }}</p>@endforeach
        @foreach (['name', ...$identifiers['enabled']] as $field)
            <label class="block text-sm font-medium">{{ __('user-management-ui::users.'.$field) }}
                <input type="{{ $field === 'email' ? 'email' : ($field === 'mobile' ? 'tel' : 'text') }}" name="{{ $field }}" value="{{ old($field, $account?->$field) }}" maxlength="255" @required($field === 'name' || in_array($field, $identifiers['required'], true)) class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            </label>
        @endforeach
        @unless ($account)
        <label class="block text-sm font-medium">{{ __('user-management-ui::users.status') }}
            <select name="active" class="mt-1 block rounded-md border border-slate-400 px-3 py-2">
                <option value="1">{{ __('user-management-ui::users.active') }}</option>
                <option value="0" @selected(old('active') === '0')>{{ __('user-management-ui::users.inactive') }}</option>
            </select>
        </label>
        <label class="block text-sm font-medium">{{ __('user-management-ui::users.credential_mode') }}
            <select name="credential_mode" class="mt-1 block rounded-md border border-slate-400 px-3 py-2">
                @foreach ($temporary ? ['none', 'permanent', 'temporary', 'generated'] : ['none', 'permanent'] as $mode)
                    <option value="{{ $mode }}" @selected(old('credential_mode') === $mode)>{{ __('user-management-ui::users.credential_'.$mode) }}</option>
                @endforeach
            </select>
        </label>
        @foreach (['password', 'password_confirmation'] as $field)
            <label class="block text-sm font-medium">{{ __('user-management-ui::users.'.$field) }}
                <input type="password" name="{{ $field }}" autocomplete="new-password" class="mt-1 block w-full rounded-md border border-slate-400 px-3 py-2">
            </label>
        @endforeach
        @if ($temporary)
            <input type="hidden" name="submission" value="{{ $submission }}">
        @endif
        @if ($roles !== [])
            <input type="hidden" name="roles_present" value="1">
            <x-access-control-ui::role-selector :options="$roles" />
        @endif
        @endunless
        <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.save') }}</button>
    </form>
@endsection
