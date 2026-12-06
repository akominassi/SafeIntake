@extends('layouts.admin')

@section('title', __('ui.setup.title'))

@section('content')
    <h1>{{ __('ui.setup.title') }}</h1>

    <section class="card" aria-labelledby="name-title">
        <h2 id="name-title">{{ __('ui.setup.name_title') }}</h2>
        <form method="post" action="{{ route('admin.setup.name') }}" class="form">
            @csrf
            @error('name')
                <p class="notice notice--error" role="alert">{{ $message }}</p>
            @enderror
            <div class="field">
                <label for="name">{{ __('ui.setup.name_title') }}</label>
                <input id="name" name="name" type="text" maxlength="120" required value="{{ old('name', $org->name) }}" aria-describedby="name-help">
                <p class="hint" id="name-help">{{ __('ui.setup.name_help') }}</p>
            </div>
            <button type="submit" class="button">{{ __('ui.setup.save') }}</button>
        </form>
    </section>

    <section class="card" aria-labelledby="key-title">
        <h2 id="key-title">{{ __('ui.setup.key_title') }}</h2>
        <p>{{ __('ui.setup.key_intro') }}</p>
        <p class="notice notice--warning">{{ __('ui.setup.key_warning') }}</p>

        @if ($org->hasKey())
            <dl class="facts">
                <dt>{{ __('ui.setup.active_key') }}</dt>
                <dd>RSA-OAEP 4096 · SHA-256</dd>
                <dt>{{ __('ui.setup.fingerprint') }}</dt>
                <dd><code>{{ $org->key_fingerprint }}</code></dd>
                <dt>{{ __('ui.setup.created_on') }}</dt>
                <dd>{{ $org->key_created_on?->locale(app()->getLocale())->isoFormat('LL') }}</dd>
            </dl>
            <p class="hint">{{ __('ui.setup.replace_warning', ['count' => $reportCount]) }}</p>
        @else
            <p class="notice notice--info">{{ __('ui.setup.no_active_key') }}</p>
        @endif

        <div class="stack">
            <button type="button" id="key-generate" class="button button--primary">{{ __('ui.setup.generate') }}</button>

            <div id="key-new" hidden>
                <dl class="facts">
                    <dt>{{ __('ui.setup.fingerprint') }}</dt>
                    <dd><code id="key-new-fingerprint"></code></dd>
                </dl>
                <p><button type="button" id="key-download" class="button">{{ __('ui.setup.download_again') }}</button></p>
                <p class="checkbox">
                    <input type="checkbox" id="key-saved">
                    <label for="key-saved">{{ __('ui.setup.confirm_saved') }}</label>
                </p>
                <button type="button" id="key-activate" class="button button--primary" disabled>{{ __('ui.setup.activate') }}</button>
            </div>

            <p id="key-status" class="notice" role="status" aria-live="polite" hidden></p>
        </div>
    </section>
@endsection

@section('data')
    <script type="application/json" id="si-setup">@json(['key_url' => route('admin.setup.key'), 'has_key' => $org->hasKey(), 'organisation' => $org->name])</script>
@endsection

@section('scripts')
    <script src="{{ asset('js/crypto.js') }}"></script>
    <script src="{{ asset('js/admin-setup.js') }}"></script>
@endsection
