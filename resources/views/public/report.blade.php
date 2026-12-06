@extends('layouts.public')

@section('title', __('ui.report.title'))

@section('content')
    <h1>{{ __('ui.report.title') }}</h1>
    <p class="lead">{{ __('ui.report.intro', ['org' => $org->displayName()]) }}</p>

    <details class="card card--quiet" open>
        <summary>{{ __('ui.report.protection_title') }}</summary>
        <ul class="checklist">
            @foreach (__('ui.report.protection') as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
        <p class="hint">{{ __('ui.report.safety_tip') }}</p>
    </details>

    @if (! $org->hasKey())
        <p class="notice notice--warning" role="status">{{ __('ui.report.not_configured') }}</p>
    @else
        <noscript><p class="notice notice--warning">{{ __('ui.report.noscript') }}</p></noscript>

        <form id="report-form" class="card form" novalidate autocomplete="off">
            <div class="field">
                <label for="category">{{ __('ui.report.category') }} <span class="req">({{ __('ui.report.required') }})</span></label>
                <select id="category" name="category" required>
                    <option value="">{{ __('ui.report.category_placeholder') }}</option>
                    @foreach ($categories as $key)
                        <option value="{{ $key }}">{{ __('ui.categories.'.$key) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="description">{{ __('ui.report.description') }} <span class="req">({{ __('ui.report.required') }})</span></label>
                <p class="hint" id="description-help">{{ __('ui.report.description_help') }}</p>
                <textarea id="description" name="description" rows="8" required maxlength="50000" aria-describedby="description-help" spellcheck="false"></textarea>
            </div>

            <div class="field-row">
                <div class="field">
                    <label for="event_date">{{ __('ui.report.event_date') }}</label>
                    <input id="event_date" name="event_date" type="date" max="{{ now()->toDateString() }}">
                </div>
                <div class="field">
                    <label for="location">{{ __('ui.report.location') }}</label>
                    <input id="location" name="location" type="text" maxlength="300" aria-describedby="location-help">
                    <p class="hint" id="location-help">{{ __('ui.report.location_help') }}</p>
                </div>
            </div>

            <div class="field">
                <label for="attachment">{{ __('ui.report.attachment') }}</label>
                <input id="attachment" name="attachment" type="file" aria-describedby="attachment-help">
                <p class="hint" id="attachment-help">{{ __('ui.report.attachment_help', ['size' => intdiv(config('safeintake.max_attachment_bytes'), 1048576)]) }}</p>
            </div>

            <p id="report-status" class="notice" role="status" aria-live="polite" hidden></p>

            <button id="report-submit" type="submit" class="button button--primary">{{ __('ui.report.submit') }}</button>
        </form>

        <section id="report-receipt" class="card receipt" tabindex="-1" hidden aria-labelledby="receipt-title">
            <h2 id="receipt-title">{{ __('ui.receipt.title') }}</h2>
            <p>{{ __('ui.receipt.text') }}</p>
            <p class="code" id="receipt-code"></p>
            <p class="notice notice--warning">{{ __('ui.receipt.warning') }}</p>
            <div class="actions">
                <button type="button" id="receipt-copy" class="button">{{ __('ui.receipt.copy') }}</button>
                <a class="button" href="{{ localized_route('track.show') }}">{{ __('ui.receipt.track') }}</a>
                <a class="button button--link" href="{{ localized_route('report.create') }}">{{ __('ui.receipt.new') }}</a>
            </div>
        </section>
    @endif
@endsection

@section('data')
    <script type="application/json" id="si-config">@json(['submit_url' => route('report.store'), 'max_file_bytes' => config('safeintake.max_attachment_bytes'), 'lang' => app()->getLocale()])</script>
    @if ($org->hasKey())
        <script type="application/json" id="si-org-key">@json(['public_key' => $org->public_key, 'fingerprint' => $org->key_fingerprint])</script>
    @endif
@endsection

@section('scripts')
    <script src="{{ asset('js/crypto.js') }}"></script>
    <script src="{{ asset('js/report.js') }}"></script>
@endsection
