@extends('layouts.admin')

@section('title', __('ui.install.title'))

@section('content')
    <div class="narrow">
        <h1>{{ __('ui.install.title') }}</h1>
        <p>{{ __('ui.install.intro') }}</p>

        <form method="post" action="{{ localized_route('admin.install.store') }}" class="card form">
            @csrf
            <div class="field">
                <label for="setup_code">{{ __('ui.install.code') }}</label>
                <p class="hint" id="setup-code-help">{{ __('ui.install.code_help') }} <code>{{ $codePath }}</code></p>
                @error('setup_code')
                    <p class="notice notice--error" id="setup-code-error" role="alert">{{ $message }}</p>
                @enderror
                <input id="setup_code" name="setup_code" type="text" value="{{ old('setup_code') }}" required maxlength="40" autocomplete="off"
                       autocapitalize="characters" spellcheck="false" class="input--code" aria-describedby="setup-code-help @error('setup_code') setup-code-error @enderror">
            </div>
            <div class="field">
                <label for="email">{{ __('ui.admin.email') }}</label>
                @error('email')
                    <p class="notice notice--error" id="email-error" role="alert">{{ $message }}</p>
                @enderror
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="255" autocomplete="username" @error('email') aria-describedby="email-error" @enderror>
            </div>
            <div class="field">
                <label for="password">{{ __('ui.install.password') }}</label>
                <p class="hint" id="password-help">{{ __('ui.install.password_help') }}</p>
                @error('password')
                    <p class="notice notice--error" id="password-error" role="alert">{{ $message }}</p>
                @enderror
                <input id="password" name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password" aria-describedby="password-help @error('password') password-error @enderror">
            </div>
            <div class="field">
                <label for="password_confirmation">{{ __('ui.install.password_confirmation') }}</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
            </div>
            <button type="submit" class="button button--primary">{{ __('ui.install.submit') }}</button>
        </form>
    </div>
@endsection
