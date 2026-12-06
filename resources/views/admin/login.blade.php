@extends('layouts.admin')

@section('title', __('ui.admin.login_title'))

@section('content')
    <div class="narrow">
        <h1>{{ __('ui.admin.login_title') }}</h1>

        <form method="post" action="{{ route('admin.login.attempt') }}" class="card form">
            @csrf
            @if ($errors->any())
                <p class="notice notice--error" role="alert">{{ $errors->first() }}</p>
            @endif
            <div class="field">
                <label for="email">{{ __('ui.admin.email') }}</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus>
            </div>
            <div class="field">
                <label for="password">{{ __('ui.admin.password') }}</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
            </div>
            <button type="submit" class="button button--primary">{{ __('ui.admin.login') }}</button>
        </form>
    </div>
@endsection
