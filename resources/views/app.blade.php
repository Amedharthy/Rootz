<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        {{--
            Ziggy serialises every named route into the page so JavaScript can
            call route(). The admin routes are gated by a feature flag, and
            listing their names in the public HTML would hand a prober the map
            of what to try -- so the whole payload is withheld when the panel
            is off. The landing page uses plain hrefs and never calls route().
        --}}
        @if (config('features.admin_panel'))
            @routes
        @endif
        @viteReactRefresh
        @vite(['resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
