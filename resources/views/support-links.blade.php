@php
    $email = config('user-management-ui.support.email');
    $supportRoute = config('user-management-ui.support.route');
    $support = null;
    if (is_string($supportRoute) && \Illuminate\Support\Facades\Route::has($supportRoute)) {
        try {
            $support = route($supportRoute, absolute: false);
        } catch (\Illuminate\Routing\Exceptions\UrlGenerationException) {
        }
    }
    $logoutName = config('user-management-ui.support.logout_route');
    $logout = is_string($logoutName) ? \Illuminate\Support\Facades\Route::getRoutes()->getByName($logoutName) : null;
@endphp
<div class="mt-5 flex flex-wrap gap-4">
    @if ($support)
        <a class="underline" href="{{ $support }}">{{ __('user-management-ui::users.support') }}</a>
    @elseif (is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL))
        <a class="underline" href="mailto:{{ $email }}">{{ __('user-management-ui::users.support') }}</a>
    @endif
    @if ($authenticated && $logout && in_array('POST', $logout->methods(), true) && $logout->parameterNames() === [])
        <form method="post" action="{{ route($logoutName, absolute: false) }}">
            @csrf
            <button class="underline">{{ __('user-management-ui::users.sign_out') }}</button>
        </form>
    @elseif (!$authenticated && \Illuminate\Support\Facades\Route::has('login'))
        <a class="underline" href="{{ route('login', absolute: false) }}">{{ __('user-management-ui::users.return_sign_in') }}</a>
    @endif
</div>
