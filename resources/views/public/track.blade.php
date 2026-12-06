@extends('layouts.public')

@section('title', __('ui.track.title'))

@section('content')
    <h1>{{ __('ui.track.title') }}</h1>
    <p class="lead">{{ __('ui.track.intro') }}</p>

    @isset($status)
        <section class="card status status--{{ $status }}" aria-labelledby="status-title">
            <h2 id="status-title">{{ __('ui.track.result') }}</h2>
            <p class="status__label">{{ __('ui.statuses.'.$status) }}</p>
            <p>{{ __('ui.status_help.'.$status) }}</p>
            <p class="hint">{{ __('ui.track.received_on', ['date' => $receivedOn->locale(app()->getLocale())->isoFormat('LL')]) }}</p>
        </section>
    @endisset

    <form method="post" action="{{ localized_route('track.check') }}" class="card form" autocomplete="off">
        @isset($error)
            <p class="notice notice--error" role="alert">{{ __('ui.track.'.$error) }}</p>
        @endisset
        <div class="field">
            <label for="code">{{ __('ui.track.code') }}</label>
            <p class="hint" id="code-help">{{ __('ui.track.code_help') }}</p>
            <input id="code" name="code" type="text" required inputmode="text" autocapitalize="characters"
                   autocomplete="off" spellcheck="false" maxlength="40" class="input--code" aria-describedby="code-help">
        </div>
        <button type="submit" class="button button--primary">{{ __('ui.track.submit') }}</button>
    </form>
@endsection
