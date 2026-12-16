@extends('adminlte::page')

@section('title', 'Cronogramas')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Cronogramas de sistemas</h1>
            <p class="text-muted mb-0">Registre cada sistema en desarrollo y lleve el avance de sus etapas.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="modalNuevo()" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Nuevo sistema
            </button>
        </div>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <style>
        .tabla-admin a.celda-nombre:hover { color: #007bff !important; text-decoration: none; }
    </style>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="card tarjeta-admin">
                <div class="card-header d-flex align-items-center">
                    <h3 class="card-title mb-0">Sistemas</h3>
                    <span class="badge badge-pill badge-primary ml-2" id="total-sistemas"></span>
                </div>
                <div class="card-body">
                    <div id="tablaDatatable">
                        <div class="text-center text-muted p-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal: nuevo sistema --}}
    <div class="modal fade" id="modalNuevo">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="formulario-nuevo" onsubmit="event.preventDefault(); guardar();" novalidate>
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-project-diagram mr-2 text-primary"></i>Nuevo sistema</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="nombre-nuevo">Nombre del sistema <span class="text-danger">*</span></label>
                            <input type="text" maxlength="200" class="form-control" id="nombre-nuevo" autocomplete="off"
                                   placeholder="Ejemplo: SISTEMA DE INVENTARIO" style="text-transform: uppercase">
                        </div>
                        <div class="row">
                            <div class="col-md-8 form-group">
                                <label for="unidad-nuevo">Unidad solicitante</label>
                                <select class="form-control" id="unidad-nuevo">
                                    <option value="">Seleccione la unidad</option>
                                    @foreach($arrayUnidades as $unidad)
                                        <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 form-group">
                                <label for="fecha-nuevo">Fecha de inicio</label>
                                <input type="date" class="form-control" id="fecha-nuevo">
                            </div>
                        </div>
                        <div class="form-group mb-2">
                            <label for="descripcion-nuevo">Descripción del sistema</label>
                            <textarea class="form-control" id="descripcion-nuevo" rows="3" maxlength="3000"
                                      placeholder="¿Para qué sirve el sistema?"></textarea>
                        </div>
                        <small class="text-muted"><i class="fas fa-info-circle mr-1"></i>Se crea con las etapas del formato: Análisis, Diseño, Desarrollo, Pruebas e Implementación. Luego puede editarlas.</small>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" id="btn-guardar" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i> Crear y abrir
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>
    <script>
        const RUTA_TABLA = "{{ url('/admin/cronogramas/tabla') }}";
        const RUTA_VER = "{{ url('/admin/cronogramas') }}/";
        let guardando = false;

        function recargar() {
            $('#tablaDatatable').load(RUTA_TABLA, function () {
                $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[2, 'desc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: 'full_numbers',
                    columnDefs: [{ targets: 4, orderable: false, searchable: false }],
                    lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todo']],
                    pageLength: 25,
                    language: {
                        sLengthMenu: 'Mostrar _MENU_ registros',
                        sZeroRecords: 'No se encontró ningún sistema',
                        sEmptyTable: 'Todavía no hay sistemas. Use "Nuevo sistema" para crear el primero.',
                        sInfo: 'Mostrando _START_ a _END_ de _TOTAL_ registros',
                        sInfoEmpty: 'Mostrando 0 a 0 de 0 registros',
                        sInfoFiltered: '(filtrado de _MAX_)',
                        sSearch: 'Buscar:',
                        oPaginate: { sFirst: 'Primero', sLast: 'Último', sNext: 'Siguiente', sPrevious: 'Anterior' }
                    },
                    dom:
                        "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "<'table-responsive'tr>" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });
                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Sistema o unidad');
                $('#total-sistemas').text($('#tabla').data('total'));
            });
        }

        $(function () {
            recargar();

            $('#unidad-nuevo').select2({
                theme: 'bootstrap-5',
                width: '100%',
                dropdownParent: $('#modalNuevo'),
                language: { noResults: function () { return 'No se encontró la unidad'; } }
            });

            $('#modalNuevo').on('shown.bs.modal', function () { $('#nombre-nuevo').trigger('focus'); });
            $('#nombre-nuevo').on('input', function () { $(this).removeClass('is-invalid'); });
        });

        function modalNuevo() {
            document.getElementById('formulario-nuevo').reset();
            $('#unidad-nuevo').val('').trigger('change');
            $('#fecha-nuevo').val(new Date().toLocaleDateString('en-CA'));
            $('#modalNuevo').modal('show');
        }

        function guardar() {
            if (guardando) return;

            const nombre = $('#nombre-nuevo').val().trim();
            if (!nombre) {
                $('#nombre-nuevo').addClass('is-invalid').trigger('focus');
                return toastr.error('Escriba el nombre del sistema');
            }

            guardando = true;
            const boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Creando...');

            axios.post('/admin/cronogramas/nuevo', {
                nombre: nombre,
                unidad: $('#unidad-nuevo').val(),
                fecha_inicio: $('#fecha-nuevo').val(),
                descripcion: $('#descripcion-nuevo').val()
            })
                .then(function (r) {
                    if (r.data.success === 1) {
                        window.location.href = RUTA_VER + r.data.id;
                        return;
                    }
                    toastr.error(r.data.mensaje || 'No se pudo crear el sistema');
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Crear y abrir');
                })
                .catch(function () {
                    toastr.error('No se pudo crear el sistema');
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Crear y abrir');
                });
        }

        function borrar(id, nombre) {
            Swal.fire({
                title: '¿Eliminar sistema?',
                html: 'Se eliminará <b>' + $('<div>').text(nombre).html() + '</b> con todas sus etapas.<br>Esta acción no se puede deshacer.',
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    return axios.post('/admin/cronogramas/borrar', { id: id })
                        .then(function (r) { return r.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (res) {
                if (!res.value) return;
                if (res.value.success === 1) {
                    toastr.success('Sistema eliminado');
                } else {
                    toastr.error('No se pudo eliminar el sistema');
                }
                recargar();
            });
        }
    </script>
@endsection
