@extends('user-management-ui::layout')
@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.'.$operation) }}</h1>
    <p class="mt-2">{{ $account->name }}</p>
    @if ($operation === 'delete')<p class="mt-2">{{ __('user-management-ui::users.delete_retention') }}</p>@endif
    <form method="post" action="{{ route('user-management-ui.users.lifecycle.submit', ['user' => $account->id, 'operation' => $operation]) }}" class="mt-5 space-y-4">
        @csrf
        <label><input type="checkbox" name="confirmed" value="1" required> {{ __('user-management-ui::users.confirm') }}</label>
        @error('confirmed')<p role="alert" class="text-red-800">{{ $message }}</p>@enderror
        <div>
            <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.'.$operation) }}</button>
            <a class="ml-3 underline" href="{{ route('user-management-ui.users.show', ['user' => $account->id, 'deleted' => $account->deletedAt ? '1' : null]) }}">{{ __('user-management-ui::users.cancel') }}</a>
        </div>
    </form>
@endsection
