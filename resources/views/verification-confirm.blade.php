@extends('user-management-ui::layout')
@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.verification_confirmation', [
        'action' => __('user-management-ui::users.'.$intent),
        'identifier' => __('user-management-ui::users.'.$identifier),
        'account' => $account->name,
    ]) }}</h1>
    <form method="post" action="{{ route('user-management-ui.users.verify', ['user' => $account->id, 'identifier' => $identifier, 'intent' => $intent]) }}" class="mt-5 space-y-4">
        @csrf
        <label><input type="checkbox" name="confirmed" value="1" required> {{ __('user-management-ui::users.confirm') }}</label>
        @error('confirmed')<p role="alert" class="text-red-800">{{ $message }}</p>@enderror
        <div>
            <button class="rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.'.$intent) }}</button>
            <a class="ml-3 underline" href="{{ route('user-management-ui.users.show', ['user' => $account->id]) }}">{{ __('user-management-ui::users.cancel') }}</a>
        </div>
    </form>
@endsection
