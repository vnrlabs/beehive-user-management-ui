@extends('user-management-ui::layout')

@section('content')
    <h1 class="text-2xl font-semibold">{{ __('user-management-ui::users.temporary_result') }}</h1>
    @if ($password !== null)
        <p class="my-4 max-w-prose">{{ __('user-management-ui::users.temporary_warning') }}</p>
        <label class="block font-medium">{{ __('user-management-ui::users.password') }}
            <input id="generated-credential" readonly value="{{ $password }}" autocomplete="off" spellcheck="false" class="mt-1 block w-full max-w-md rounded-md border border-slate-400 px-3 py-2 font-mono">
        </label>
        <button type="button" id="copy-credential" class="my-3 rounded-md bg-slate-900 px-4 py-2 text-white">{{ __('user-management-ui::users.copy_password') }}</button>
        <script>
            const credential = document.getElementById('generated-credential');
            document.getElementById('copy-credential').addEventListener('click', async () => {
                credential.select();
                if (navigator.clipboard) {
                    try { await navigator.clipboard.writeText(credential.value); } catch {}
                }
            });
            window.addEventListener('pagehide', () => credential.value = '');
        </script>
    @else
        <p class="my-4 max-w-prose">{{ __('user-management-ui::users.temporary_unavailable') }}</p>
    @endif
    <div><a class="underline" href="{{ $returnRoute }}">{{ __('user-management-ui::users.continue') }}</a></div>
@endsection
