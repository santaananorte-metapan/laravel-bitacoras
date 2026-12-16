<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo') — Sistema Municipal de Ticket de Soporte</title>

    <link rel="icon" type="image/png" href="{{ asset('images/escudo-blanco.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/sweetalert2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/login/acceso.css') }}?v={{ filemtime(public_path('css/login/acceso.css')) }}" rel="stylesheet">
    @stack('css')
</head>

<body>
<main class="login-wrap @yield('clase_wrap')">

    <div class="brand">
        <img src="{{ asset('images/logosantaana_blanco.png') }}" alt="">
        <div class="brand-name">SANTA ANA NORTE</div>
        <div class="brand-country">EL SALVADOR</div>
        <div class="brand-subtitle">Sistema Municipal de Ticket de Soporte</div>
    </div>

    <div class="login-card">
        @yield('contenido')
    </div>

    @hasSection('enlace')
        <div class="enlace-pie">@yield('enlace')</div>
    @endif

    @yield('lateral')

</main>

<script src="{{ asset('js/jquery.min.js') }}"></script>
<script src="{{ asset('js/toastr.min.js') }}"></script>
<script src="{{ asset('js/axios.min.js') }}"></script>
<script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
<script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
<script src="{{ asset('js/acceso.js') }}?v={{ filemtime(public_path('js/acceso.js')) }}"></script>
@stack('js')
</body>
</html>
