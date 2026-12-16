<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ __('ui.app_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-quick-exit-enabled data-exit-url="{{ config('safeintake.quick_exit_url') }}">
    <a class="skip-link" href="#main">{{ __('ui.skip_link') }}</a>

    <header class="topbar">
        <div class="topbar__inner">
            <a class="brand" href="{{ localized_route('report.create') }}">{{ __('ui.app_name') }}</a>
            <nav class="topbar__nav" aria-label="{{ __('ui.app_name') }}">
                <a href="{{ localized_route('report.create') }}" @if(request()->routeIs('report.*')) aria-current="page" @endif>{{ __('ui.nav.report') }}</a>
                <a href="{{ localized_route('track.show') }}" @if(request()->routeIs('track.*')) aria-current="page" @endif>{{ __('ui.nav.track') }}</a>
            </nav>
            <div class="topbar__tools">
                <a class="topbar__tool" href="{{ url()->current() }}?lang={{ __('ui.lang_switch_code') }}" lang="{{ __('ui.lang_switch_code') }}" hreflang="{{ __('ui.lang_switch_code') }}">{{ __('ui.lang_switch') }}</a>
                <a class="quick-exit" href="{{ config('safeintake.quick_exit_url') }}" rel="noreferrer noopener" data-quick-exit>{{ __('ui.quick_exit') }}</a>
            </div>
        </div>
    </header>

    <main id="main" class="container" tabindex="-1">
        <p class="quick-exit-hint">{{ __('ui.quick_exit_hint') }}</p>
        @yield('content')
    </main>

    <footer class="footer">
        <p>{{ __('ui.footer') }}</p>
    </footer>

    <script type="application/json" id="si-i18n">@json(__('ui.js'))</script>
    @yield('data')
    <script src="{{ asset('js/common.js') }}"></script>
    @yield('scripts')
</body>
</html>
