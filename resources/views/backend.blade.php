<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" style="background-color: rgb(243 244 246);">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- <link rel="icon" href="<%= BASE_URL %>favicon.ico"> -->

    <title>{{ config('app.name') }}</title>

    <!-- Splash Screen/Loader Styles -->
    {{-- <link rel="stylesheet" type="text/css" href="{{ asset(mix('css/loader.css')) }}" /> --}}
    {{ Vite::useHotFile('backend.hot')->useBuildDirectory('/build/backend')->withEntryPoints('packages/backend/css/loader.css') }}

    <!-- Styles -->
    {{-- <link rel="stylesheet" href="{{ asset(mix('css/core.css')) }}"> --}}

    <!-- Favicon -->
    <link rel="shortcut icon" href="{{ asset('logo.png') }}">

    <!-- Font -->
    <link
        href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,300;0,400;0,500;0,600;1,400&display=swap"
        rel="stylesheet">

    {{ Vite::useHotFile('backend.hot')->useBuildDirectory('/build/backend')->withEntryPoints(['packages/backend/src/main.js']) }}
</head>

<body>
    <noscript>
        <strong>We're sorry but Vuexy - Vuejs, HTML & Laravel Admin Dashboard Template doesn't work properly without
            JavaScript enabled. Please enable it to continue.</strong>
    </noscript>
    <div id="loading-bg">
        <div class="loading-logo">
            <img src="{{ asset('logo.png') }}" alt="Logo" />
        </div>
        <div class="loading">
            <div class="effect-1 effects"></div>
            <div class="effect-2 effects"></div>
            <div class="effect-3 effects"></div>
        </div>
    </div>
    <div id="app">
    </div>

    <!-- V-console (偵錯用) -->
    @if (env('V_CONSOLE'))
        <script src='https://cdnjs.cloudflare.com/ajax/libs/vConsole/3.3.4/vconsole.min.js'></script>
        <script>
            var vConsole = new window.VConsole();
        </script>
    @endif
</body>

</html>
