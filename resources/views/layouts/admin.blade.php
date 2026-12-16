<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ __('ui.admin.area') }}</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="admin">
    <a class="skip-link" href="#main">{{ __('ui.skip_link') }}</a>

    <header class="topbar topbar--admin">
        <div class="topbar__inner">
            <span class="brand">{{ __('ui.app_name') }} <small>{{ __('ui.admin.area') }}</small></span>
            @auth
                <nav class="topbar__nav" aria-label="{{ __('ui.admin.area') }}">
                    <a href="{{ localized_route('admin.reports.index') }}" @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif>{{ __('ui.admin.nav_reports') }}</a>
                    <a href="{{ localized_route('admin.setup') }}" @if(request()->routeIs('admin.setup')) aria-current="page" @endif>{{ __('ui.admin.nav_setup') }}</a>
                </nav>
            @endauth
            <div class="topbar__tools">
                <a class="topbar__tool" href="{{ url()->current() }}?lang={{ __('ui.lang_switch_code') }}" lang="{{ __('ui.lang_switch_code') }}" hreflang="{{ __('ui.lang_switch_code') }}">{{ __('ui.lang_switch') }}</a>
                @auth
                    <form method="post" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="topbar__tool">{{ __('ui.admin.logout') }}</button>
                    </form>
                @endauth
            </div>
        </div>
    </header>

    <main id="main" class="container container--wide" tabindex="-1">
        @if (session('status'))
            <p class="notice notice--success" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>

    <script type="application/json" id="si-i18n">@json(__('ui.js'))</script>
    @yield('data')
    <script src="{{ asset('js/common.js') }}"></script>
    @yield('scripts')
</body>
</html>
