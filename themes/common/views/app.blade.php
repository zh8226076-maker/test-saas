<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, viewport-fit=cover" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <link rel="manifest" href="/manifest.json">
    @vite(['themes/common/inertia/main.js'], 'build/common')
    @inertiaHead
    @routes
</head>

<body>
    @inertia

    <!-- V-console (偵錯用) -->
    @if (env('V_CONSOLE'))
        <script src='https://cdnjs.cloudflare.com/ajax/libs/vConsole/3.3.4/vconsole.min.js'></script>
        <script>
            var vConsole = new window.VConsole();
        </script>
    @endif
</body>

</html>
