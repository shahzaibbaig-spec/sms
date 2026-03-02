<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Unbounded:wght@300;400;600;700&display=swap" rel="stylesheet">

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Template CSS from attached file -->
        <link rel="stylesheet" href="{{ asset('templatemo/css/templatemo-ebook-landing.css') }}">
    </head>
    <body class="min-h-screen bg-slate-100 font-sans antialiased text-slate-900">
        <div x-data="{ sidebarOpen: false }" class="min-h-screen">
            <x-sidebar />

            <div class="min-h-screen lg:pl-72">
                <x-topbar />

                @isset($header)
                    <header class="border-b border-slate-200 bg-white">
                        <div class="px-4 py-4 sm:px-6 lg:px-8">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="px-4 py-6 sm:px-6 lg:px-8">
                    {{ $slot }}
                </main>
            </div>

            <div x-cloak
                 x-show="sidebarOpen"
                 x-transition.opacity
                 class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden"
                 @click="sidebarOpen = false"></div>
        </div>
    </body>
</html>

