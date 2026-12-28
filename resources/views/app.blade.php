<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="application-name" content="{{ config('app.name') }}">
        <meta name="robots" content="noindex">

        <title inertia>{{ config('app.name') }}</title>
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        {{-- Runs before the first paint, so that a dark page does not flash white. --}}
        <script nonce="{{ Vite::cspNonce() }}">
            document.documentElement.classList.toggle(
                'dark',
                (localStorage.getItem('appearance') ?? (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light')) === 'dark',
            );
        </script>

        @routes(nonce: Vite::cspNonce())
        @vite(['resources/js/app.ts', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
