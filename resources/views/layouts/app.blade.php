<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'WARUNGTRI')</title>
    <link rel="stylesheet" href="{{ asset('css/warungtri-store.css') }}?v={{ filemtime(public_path('css/warungtri-store.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/warungtri-auth.css') }}?v={{ filemtime(public_path('css/warungtri-auth.css')) }}">
</head>
<body>
    @yield('content')
    @hasSection('hide-footer')
    @else
        @include('partials.warungtri-footer')
    @endif
</body>
</html>
