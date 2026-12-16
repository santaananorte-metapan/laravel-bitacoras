@extends('adminlte::page')

@section('title', 'Usuarios')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Usuarios</h1>
            <p class="text-muted mb-0">Cree las cuentas del personal y asígneles un rol.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="modalAgregar()" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Nuevo usuario
            </button>
        </div>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />

    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">
                <div class="card tarjeta-admin">
                    <div class="card-header d-flex align-items-center">
                        <h3 class="card-title mb-0">Lista de usuarios</h3>
                        <span class="badge badge-pill badge-primary ml-2" id="total-usuarios"></span>
                    </div>
                    <div class="card-body">
                        <div id="tablaDatatable"></div>
                    </div>
                </div>
            </div>
        </section>

        {{-- Un solo modal para crear y editar --}}
        <div class="modal fade" id="modalUsuario">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <form id="formulario-usuario" onsubmit="event.preventDefault(); guardar();" autocomplete="off" novalidate>
                        <div class="modal-header">
                            <h4 class="modal-title"><i class="fas fa-user mr-2 text-primary"></i><span id="titulo-modal">Nuevo usuario</span></h4>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <input type="hidden" id="id-usuario">
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="nombre-usuario">Nombre</label>
                                    <input type="text" maxlength="50" class="form-control" id="nombre-usuario" placeholder="Nombre y apellido">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="usuario-usuario">Usuario</label>
                                    <input type="text" maxlength="50" class="form-control" id="usuario-usuario" placeholder="Con el que inicia sesión">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="email-usuario">Correo <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="email" maxlength="150" class="form-control" id="email-usuario" placeholder="nombre@dominio.com">
                                    <small class="form-text text-muted">Sirve para recuperar la contraseña.</small>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="rol-usuario">Rol</label>
                                    <select class="form-control" id="rol-usuario">
                                        @foreach($roles as $key => $value)
                                            <option value="{{ $key }}">{{ ucfirst($value) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group mb-0">
                                    <label for="password-usuario">Contraseña</label>
                                    <input type="text" maxlength="16" class="form-control" id="password-usuario" placeholder="Entre 4 y 16 caracteres">
                                    <small class="form-text text-muted" id="ayuda-password">Entre 4 y 16 caracteres.</small>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer justify-content-between">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary" id="btn-guardar">
                                <i class="fas fa-save mr-1"></i> Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        const rutaTabla = "{{ url('/admin/permisos/tabla') }}";
        const ROLES = @json($roles);
        let guardando = false;

        // Carga la tabla y le aplica DataTable (también al recargar después de guardar)
        function cargarTabla() {
            $('#tablaDatatable').load(rutaTabla, function () {
                var tabla = $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[0, 'asc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: "full_numbers",
                    columnDefs: [{ targets: 4, orderable: false, searchable: false }],
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todo"]],
                    language: {
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron usuarios",
                        sEmptyTable: "Todavía no hay usuarios",
                        sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                        sInfoFiltered: "(filtrado de _MAX_)",
                        sSearch: "Buscar:",
                        oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
                        oAria: { sSortAscending: ": ordenar ascendente", sSortDescending: ": ordenar descendente" }
                    },
                    dom:
                        "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "<'table-responsive'tr>" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Nombre, usuario o correo');

                // Filtro por rol junto al buscador
                var filtro = $('<select class="form-control form-control-sm filtro-tabla ml-2" id="filtro-rol"><option value="">Todos los roles</option></select>');
                $.each(ROLES, function (id, nombre) {
                    filtro.append($('<option>').val(nombre).text(nombre.charAt(0).toUpperCase() + nombre.slice(1)));
                });
                filtro.on('change', function () {
                    var valor = $.fn.dataTable.util.escapeRegex(this.value);
                    tabla.column(3).search(valor ? '^' + valor + '$' : '', true, false).draw();
                });
                $('#tabla_filter').append(filtro);

                $('#total-usuarios').text(tabla.rows().count());
            });
        }

        $(document).ready(function () {
            cargarTabla();
            $('#modalUsuario').on('shown.bs.modal', function () { $('#nombre-usuario').trigger('focus'); });
        });

        function recargar() {
            cargarTabla();
        }

        function abrirModal(editando) {
            $('#titulo-modal').text(editando ? 'Editar usuario' : 'Nuevo usuario');
            $('#password-usuario').attr('placeholder', editando ? 'Dejar vacío para no cambiarla' : 'Entre 4 y 16 caracteres');
            $('#ayuda-password').text(editando ? 'Solo escríbala si desea cambiarla.' : 'Entre 4 y 16 caracteres.');
            $('#modalUsuario').modal('show');
        }

        function modalAgregar() {
            document.getElementById('formulario-usuario').reset();
            $('#id-usuario').val('');
            abrirModal(false);
        }

        function verInformacion(id) {
            openLoading();
            document.getElementById('formulario-usuario').reset();

            axios.post('/admin/permisos/info-usuario', { id: id })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success === 1) {
                        var info = response.data.info;
                        $('#id-usuario').val(info.id);
                        $('#nombre-usuario').val(info.nombre);
                        $('#usuario-usuario').val(info.usuario);
                        $('#email-usuario').val(info.email || '');
                        if (response.data.idrol.length) $('#rol-usuario').val(response.data.idrol[0]);
                        abrirModal(true);
                    } else {
                        toastr.error('Usuario no encontrado');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Usuario no encontrado');
                });
        }

        // Solo aparece en usuarios sin registros; el servidor lo vuelve a revisar
        function modalBorrar(id, nombre) {
            Swal.fire({
                title: '¿Eliminar a "' + $('<div>').text(nombre).html() + '"?',
                html: 'Este usuario no ha registrado nada en el sistema.<br>Ya no podrá iniciar sesión.',
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
                focusCancel: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    return axios.post('/admin/permisos/borrar-usuario', { id: id })
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Usuario eliminado');
                } else if (r.value.success === 2) {
                    toastr.error('El usuario ya tiene registros, no se puede eliminar');
                } else if (r.value.success === 3) {
                    toastr.error('No puede eliminar su propia cuenta');
                } else {
                    toastr.error('No se pudo eliminar');
                }
                recargar();
            });
        }

        function guardar() {
            if (guardando) return;

            var id = $('#id-usuario').val();
            var nombre = $('#nombre-usuario').val().trim();
            var usuario = $('#usuario-usuario').val().trim();
            var email = $('#email-usuario').val().trim();
            var password = $('#password-usuario').val();
            var idrol = $('#rol-usuario').val();

            if (nombre === '') return toastr.error('Nombre es requerido');
            if (usuario === '') return toastr.error('Usuario es requerido');
            if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                return toastr.error('Correo no válido, ejemplo: nombre@dominio.com');
            }
            if (!idrol) return toastr.error('Rol es requerido');
            if (!id && password === '') return toastr.error('Contraseña es requerida');
            if (password !== '' && (password.length < 4 || password.length > 16)) {
                return toastr.error('La contraseña debe tener entre 4 y 16 caracteres');
            }

            var formData = new FormData();
            if (id) formData.append('id', id);
            formData.append('nombre', nombre);
            formData.append('usuario', usuario);
            formData.append('email', email);
            formData.append('password', password);
            formData.append('rol', idrol);

            guardando = true;
            var boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post(id ? '/admin/permisos/editar-usuario' : '/admin/permisos/nuevo-usuario', formData)
                .then(function (response) {
                    var r = response.data.success;
                    if (r === 1) {
                        toastr.error('Ese usuario ya existe');
                    } else if (r === 5) {
                        toastr.error('Ese correo ya está registrado en otro usuario');
                    } else if (r === 2) {
                        toastr.success(id ? 'Usuario actualizado' : 'Usuario agregado');
                        $('#modalUsuario').modal('hide');
                        recargar();
                    } else {
                        toastr.error('No se pudo guardar');
                    }
                })
                .catch(function () {
                    toastr.error('No se pudo guardar');
                })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar');
                });
        }
    </script>
@endsection
