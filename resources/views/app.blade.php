<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" @isset($appearance) data-theme="{{ $appearance }}" @endisset @class(['dark' => ($appearance ?? 'system') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- Inline script to detect system dark mode preference and apply it immediately --}}
        <script>
            (function() {
                const appearance = '{{ $appearance ?? "system" }}';

                if (appearance === 'system') {
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;

                    if (prefersDark) {
                        document.documentElement.classList.add('dark');
                    }
                }
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #ffffff;
            }

            html.dark {
                background-color: #09090b;
            }
        </style>

        <link rel="icon" href="/image/favicon.png" type="image/png">
        <link rel="apple-touch-icon" href="/image/apple-touch-icon.png">

        @fonts

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        @php($seo = $page['props']['seo'] ?? null)
        @if ($seo)
            @php($seoTitle = $seo['title'] ?: ($page['props']['company']['name'] ?? config('app.name')))
            @if ($seo['description'])
                <meta name="description" content="{{ $seo['description'] }}">
                <meta property="og:description" content="{{ $seo['description'] }}">
            @endif
            <meta property="og:title" content="{{ $seoTitle }}">
            <meta property="og:type" content="website">
            @if ($seo['image'])
                <meta property="og:image" content="{{ url($seo['image']) }}">
            @endif
        @endif

        <x-inertia::head>
            <title>{{ empty($page['props']['seo']['title']) ? '' : $page['props']['seo']['title'].' - ' }}{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
