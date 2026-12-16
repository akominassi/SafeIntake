<?php

if (! function_exists('localized_route')) {
    /**
     * route() that keeps the current language in the URL (?lang=en),
     * since public pages carry no cookie to remember it.
     */
    function localized_route(string $name, array $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if ($locale !== config('safeintake.default_locale')) {
            $parameters['lang'] = $locale;
        }

        return route($name, $parameters);
    }
}
