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
    <body class="font-sans antialiased sms-body">
        <div x-data="{ sidebarOpen: false }" class="sms-shell min-h-screen">
            @include('layouts.navigation')

            <div class="sms-main-column">
                <header class="sms-main-topbar">
                    <button type="button" class="sms-mobile-menu-button" @click="sidebarOpen = !sidebarOpen">
                        <span aria-hidden="true">&#9776;</span>
                        <span class="sms-button-label">Menu</span>
                    </button>
                </header>

                @isset($header)
                    <header class="sms-page-header">
                        <div class="sms-page-header-inner">
                            {{ $header }}
                        </div>
                    </header>
                @endisset

                <main class="sms-page-main">
                    {{ $slot }}
                </main>
            </div>

            <div class="sms-mobile-overlay" x-cloak x-show="sidebarOpen" @click="sidebarOpen = false"></div>
        </div>
    </body>
</html>

