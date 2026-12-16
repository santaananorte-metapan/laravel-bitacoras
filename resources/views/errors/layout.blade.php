{{--
    Diseño común de las páginas de error. No usa sesión, usuario ni base de datos
    para que se pueda mostrar siempre (incluso sin iniciar sesión o si falla la BD).
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('codigo') · @yield('titulo') — Sistema Municipal de Ticket de Soporte</title>
    <link rel="icon" type="image/png" href="{{ asset('images/escudo-blanco.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="{{ asset('plugins/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html { height: 100%; }
        body {
            margin: 0; min-height: 100%;
            display: flex; justify-content: center;
            padding: 32px 16px;
            background: #1e2433; color: #111827;
            font-family: 'Outfit', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }
        .wrap { width: 100%; max-width: 520px; margin: auto 0; text-align: center; }
        .brand img { width: 120px; max-width: 40vw; height: auto; display: block; margin: 0 auto; }
        .brand-name { margin-top: 10px; font-family: Georgia, 'Times New Roman', serif; font-size: 22px; font-weight: 700; letter-spacing: 1px; color: #fff; }
        .brand-subtitle { margin-top: 6px; font-size: 14px; color: #c7d2fe; }
        .card {
            margin-top: 28px; background: #fff; border-radius: 14px;
            padding: 36px 32px; box-shadow: 0 20px 45px rgba(0, 0, 0, .35);
        }
        .icono {
            width: 72px; height: 72px; margin: 0 auto 14px; border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 30px; color: var(--color); background: var(--fondo);
        }
        .codigo { font-size: 56px; font-weight: 700; line-height: 1; color: var(--color); letter-spacing: 2px; }
        h1 { margin: 10px 0 8px; font-size: 22px; font-weight: 600; }
        p { margin: 0 auto; max-width: 380px; font-size: 15px; line-height: 1.5; color: #6b7280; }
        .acciones { margin-top: 26px; display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px;
            height: 44px; padding: 0 20px; border-radius: 8px; border: 0;
            font: 600 15px inherit; font-family: inherit; text-decoration: none; cursor: pointer;
            transition: background .15s, border-color .15s;
        }
        .btn-principal { background: #4f5bff; color: #fff; }
        .btn-principal:hover { background: #3d48e6; }
        .btn-secundario { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        .btn-secundario:hover { border-color: #9ca3af; }
        .pie { margin-top: 18px; font-size: 13px; color: #9ca3af; }
    </style>
</head>
<body>
<main class="wrap" style="--color: @yield('color', '#4f5bff'); --fondo: @yield('fondo', '#eef0ff');">
    <div class="brand">
        <img src="{{ asset('images/logosantaana_blanco.png') }}" alt="">
        <div class="brand-name">SANTA ANA NORTE</div>
        <div class="brand-subtitle">Sistema Municipal de Ticket de Soporte</div>
    </div>

    <div class="card">
        <div class="icono"><i class="fas @yield('icono', 'fa-exclamation-triangle')"></i></div>
        <div class="codigo">@yield('codigo')</div>
        <h1>@yield('titulo')</h1>
        <p>@yield('mensaje')</p>

        <div class="acciones">
            <a href="javascript:history.length > 1 ? history.back() : location.assign('{{ url('/') }}')" class="btn btn-secundario">
                <i class="fas fa-arrow-left"></i> Regresar
            </a>
            @hasSection('accion')
                @yield('accion')
            @else
                <a href="{{ url('/') }}" class="btn btn-principal"><i class="fas fa-home"></i> Ir al inicio</a>
            @endif
        </div>
    </div>

    <div class="pie">¿Necesita ayuda? <a href="{{ url('/soporte') }}" style="color:#c7d2fe">Cree un ticket de soporte</a></div>
</main>
</body>
</html>
