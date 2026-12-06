@extends('layouts.admin')

@section('title', __('ui.reports.title'))

@section('content')
    <h1>{{ __('ui.reports.title') }} <small class="muted">· {{ trans_choice('ui.reports.count', $reports->count(), ['count' => $reports->count()]) }}</small></h1>

    @if (! $org->hasKey())
        <p class="notice notice--warning">{{ __('ui.reports.no_key') }}
            <a href="{{ localized_route('admin.setup') }}">{{ __('ui.reports.go_setup') }}</a></p>
    @endif

    <section class="card key-panel" aria-labelledby="key-title">
        <h2 id="key-title">{{ __('ui.reports.key_title') }}</h2>
        <p class="hint">{{ __('ui.reports.key_help') }}</p>
        @if ($org->hasKey())
            <p class="hint">{{ __('ui.reports.active_key', ['fp' => $org->key_fingerprint]) }}</p>
        @endif
        <div class="key-panel__controls">
            <label for="key-file" class="button">{{ __('ui.reports.key_file') }}</label>
            <input id="key-file" type="file" accept=".json,application/json" class="visually-hidden">
            <button type="button" id="key-forget" class="button button--link" hidden>{{ __('ui.reports.key_forget') }}</button>
        </div>
        <p id="key-status" class="notice" role="status" aria-live="polite" hidden></p>
    </section>

    @if ($reports->isEmpty())
        <p class="muted">{{ __('ui.reports.empty') }}</p>
    @else
        <ul class="report-list">
            @foreach ($reports as $report)
                <li class="card report"
                    data-report
                    data-payload-url="{{ route('admin.reports.payload', $report) }}"
                    data-attachment-url="{{ route('admin.reports.attachment', $report) }}"
                    data-status-url="{{ route('admin.reports.status', $report) }}"
                    data-delete-url="{{ route('admin.reports.destroy', $report) }}"
                    data-fingerprint="{{ $report->key_fingerprint }}">
                    <div class="report__head">
                        <span class="report__date">{{ __('ui.reports.received_on', ['date' => $report->received_on->locale(app()->getLocale())->isoFormat('LL')]) }}</span>
                        <span class="report__category" data-field="category">—</span>
                        <label class="report__status">
                            <span class="visually-hidden">{{ __('ui.reports.status') }}</span>
                            <select data-status>
                                @foreach (\App\Models\Report::STATUSES as $status)
                                    <option value="{{ $status }}" @selected($report->status === $status)>{{ __('ui.statuses.'.$status) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>

                    <p class="report__locked muted" data-locked>🔒 {{ __('ui.reports.encrypted') }}</p>

                    <dl class="report__body" data-body hidden>
                        <dt>{{ __('ui.reports.description') }}</dt>
                        <dd class="report__description" data-field="description"></dd>
                        <dt>{{ __('ui.reports.event_date') }}</dt>
                        <dd data-field="event_date"></dd>
                        <dt>{{ __('ui.reports.location') }}</dt>
                        <dd data-field="location"></dd>
                        @if ($report->hasAttachment())
                            <dt>{{ __('ui.reports.attachment') }}</dt>
                            <dd>
                                <span data-field="attachment_name"></span>
                                <button type="button" class="button button--small" data-download>{{ __('ui.reports.download') }}</button>
                            </dd>
                        @endif
                    </dl>

                    <div class="report__foot">
                        <p class="report__message" data-message role="status" aria-live="polite"></p>
                        <button type="button" class="button button--danger button--small" data-delete>{{ __('ui.reports.delete') }}</button>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
@endsection

@section('data')
    <script type="application/json" id="si-admin">@json(['active_fingerprint' => $org->key_fingerprint, 'categories' => __('ui.categories')])</script>
@endsection

@section('scripts')
    <script src="{{ asset('js/crypto.js') }}"></script>
    <script src="{{ asset('js/admin-reports.js') }}"></script>
@endsection
