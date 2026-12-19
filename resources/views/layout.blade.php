@extends('ui-shell::layouts.admin')

@section('header')
    @parent
    @if (session()->has('user-management-ui.status'))
        <p role="status" class="text-sm text-slate-700">{{ session('user-management-ui.status') }}</p>
    @endif
@endsection
