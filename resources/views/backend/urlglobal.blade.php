<!-- ICONO GLOBAL DE LAS PESTAÑAS -->
@section('meta_tags')
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/escudo-blanco.png') }}">
@endsection

<!-- NOMBRE DEL SISTEMA EN DOS LÍNEAS JUNTO AL ESCUDO DEL MENÚ IZQUIERDO -->
@push('css')
    <style>
        .brand-link .marca-sistema { display: inline-block; font-size: .82rem; line-height: 1.15; vertical-align: middle; white-space: normal; }
        .sidebar-mini.sidebar-collapse .main-sidebar:not(:hover) .marca-sistema { display: none; }
    </style>
@endpush

<!-- CERRAR SESIÓN DESDE EL MENÚ IZQUIERDO (se envía por POST con el token CSRF) -->
@push('js')
    <form id="form-cerrar-sesion" action="{{ route('admin.logout') }}" method="POST" style="display:none">
        @csrf
    </form>
    <script>
        document.addEventListener('click', function (e) {
            var enlace = e.target.closest('#menu-cerrar-sesion');
            if (!enlace) return;
            e.preventDefault();
            document.getElementById('form-cerrar-sesion').submit();
        });
    </script>
@endpush
