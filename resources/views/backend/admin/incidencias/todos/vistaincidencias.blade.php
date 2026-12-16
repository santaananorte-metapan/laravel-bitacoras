@extends('adminlte::page')

@section('title', 'Lista - Incidencias')

@section('content_header')
    <h1>Lista - Incidencias</h1>
@stop
{{-- Activa plugins que necesitas --}}
@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">

    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@section('content')

    <div id="divcontenedor">

        <section class="content-header">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <label>Usuario: {{ $infoUsuario->nombre }}</label>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item">Bitacoras</li>
                        <li class="breadcrumb-item active">Listado de Incidencias</li>
                    </ol>
                </div>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <div class="card card-gray-dark">
                    <div class="card-header">
                        <h3 class="card-title">Listado de Incidencias</h3>
                        @include('backend.admin.partials.botonesexportar', ['tipo' => 'incidencias'])
                    </div>
                    <div class="card-body">

                        {{-- FILTROS --}}
                        <div class="row mb-3">
                            <div class="col-md-4 col-lg-2 mb-2">
                                <label>Desde</label>
                                <input type="date" class="form-control" id="filtro-desde">
                            </div>
                            <div class="col-md-4 col-lg-2 mb-2">
                                <label>Hasta</label>
                                <input type="date" class="form-control" id="filtro-hasta">
                            </div>
                            <div class="col-md-4 col-lg-2 mb-2">
                                <label>Unidad</label>
                                <select class="form-control" id="filtro-unidad">
                                    <option value="">Todas</option>
                                    @foreach($arrayUnidades as $unidad)
                                        <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4 col-lg-2 mb-2">
                                <label>Estado</label>
                                <select class="form-control" id="filtro-estado">
                                    <option value="">Todos</option>
                                    <option value="0">Pendiente</option>
                                    <option value="1">En proceso</option>
                                    <option value="2">Completado</option>
                                </select>
                            </div>
                            <div class="col-md-4 col-lg-2 mb-2">
                                <label>Nivel</label>
                                <select class="form-control" id="filtro-nivel">
                                    <option value="">Todos</option>
                                    <option value="1">Ordinarios</option>
                                    <option value="2">Relevantes</option>
                                    <option value="3">Críticos</option>
                                </select>
                            </div>
                            <div class="col-md-4 col-lg-2 mb-2">
                                <label>Atendió</label>
                                <select class="form-control" id="filtro-usuario">
                                    <option value="">Todos</option>
                                    @foreach($arrayUsuarios as $usuario)
                                        <option value="{{ $usuario->id }}">{{ $usuario->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 d-flex justify-content-end">
                                <button type="button" class="btn btn-default mr-2" onclick="limpiarFiltro()">
                                    Limpiar
                                </button>
                                <button type="button" class="btn btn-primary" onclick="filtrar()">
                                    <i class="fas fa-search"></i> Filtrar
                                </button>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div id="tablaDatatable">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- modal editar -->
        <div class="modal fade" id="modalEditar">
            <div class="modal-dialog modal-xl">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title">Editar Registro</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-editar">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12">

                                        <div class="form-group">
                                            <input type="hidden" id="id-editar">
                                        </div>

                                        <div class="row">
                                            <div class="form-group col-md-2">
                                                <label>Fecha <span style="color: red">*</span></label>
                                                <input type="date" class="form-control" id="fechahora-nuevo">
                                            </div>
                                            <div class="form-group col-md-2">
                                                <label>Hora <span style="color: red">*</span></label>
                                                <input type="time" class="form-control" id="hora-nuevo">
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label>Estado <span style="color: red">*</span></label>
                                                <select class="form-control" id="select-estado" onchange="cambioEstadoEditar()">
                                                    <option value="0">Pendiente</option>
                                                    <option value="1">En proceso</option>
                                                    <option value="2">Completado</option>
                                                </select>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label>Atendió</label>
                                                <select class="form-control" id="select-atendio">
                                                    <option value="">— Nadie —</option>
                                                    @foreach($arrayUsuarios as $usuario)
                                                        <option value="{{ $usuario->id }}">{{ $usuario->nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="form-group col-md-4">
                                                <label>Unidad <span style="color: red">*</span></label>
                                                <select class="form-control" id="select-unidad">
                                                    @foreach($arrayUnidades as $unidad)
                                                        <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label>Usuario</label>
                                                <input type="text" maxlength="100" class="form-control" id="solicitante-nuevo"
                                                       placeholder="Nombre de quien reportó">
                                            </div>
                                            <div class="form-group col-md-4">
                                                <label>ID de RustDesk</label>
                                                <input type="text" maxlength="30" class="form-control" id="rustdesk-nuevo"
                                                       placeholder="ID de RustDesk">
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>Tipo Incidente</label>
                                            <textarea maxlength="3000" rows="3" class="form-control" id="tipo-nuevo"
                                                      placeholder="Tipo de Incidente"></textarea>
                                        </div>

                                        <div class="form-group">
                                            <label>Sistema Afectado</label>
                                            <input type="text" maxlength="3000" class="form-control" id="sistema-nuevo"
                                                   placeholder="Sistema Afectado">
                                        </div>

                                        <div class="form-group">
                                            <label>Nivel: <span style="color: red">*</span></label>
                                            <br>
                                            <select width="100%" class="form-control" id="select-nivel">
                                                <option value="1">Ordinarios</option>
                                                <option value="2">Relevantes</option>
                                                <option value="3">Críticos</option>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label>Medida Correctivas</label>
                                            <input type="text" maxlength="3000" class="form-control" id="medida-nuevo"
                                                   placeholder="Medidas Correctivas">
                                        </div>

                                        <div class="form-group">
                                            <label>Observaciones</label>
                                            <input type="text" maxlength="3000" class="form-control"
                                                   id="observacion-nuevo" placeholder="Observaciones">
                                        </div>

                                        <div class="form-group">
                                            <label>Foto o documento</label>
                                            <div id="documento-actual" class="mb-2" style="display:none">
                                                <a id="documento-enlace" href="#" target="_blank" rel="noopener">
                                                    <i class="fas fa-paperclip mr-1"></i>Ver adjunto actual
                                                </a>
                                                <div class="form-check mt-1">
                                                    <input class="form-check-input" type="checkbox" id="documento-quitar">
                                                    <label class="form-check-label" for="documento-quitar">Quitar el adjunto</label>
                                                </div>
                                            </div>
                                            <input type="file" class="form-control-file" id="documento-nuevo"
                                                   accept=".jpg,.jpeg,.png,.pdf">
                                            <small class="text-muted">PNG, JPG o PDF · máximo 5 MB. Si eliges uno, reemplaza al actual.</small>
                                        </div>

                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cerrar</button>
                        <button type="button"
                                style="font-weight: bold; background-color: #28a745; color: white !important;"
                                id="btn-guardar" class="btn btn-success btn-sm"
                                onclick="editar()">Actualizar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

@stop



@section('js')




    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    @include('backend.admin.partials.scriptsexportar')
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>
        const rutaTabla = "{{ url('/admin/bitacora/lista/incidencias/tabla') }}";

        // filtros que usan la tabla y el PDF
        function filtrosListado() {
            return {
                desde: $('#filtro-desde').val(),
                hasta: $('#filtro-hasta').val(),
                estado: $('#filtro-estado').val(),
                unidad: $('#filtro-unidad').val(),
                nivel: $('#filtro-nivel').val(),
                usuario: $('#filtro-usuario').val()
            };
        }

        function initDataTable() {
            // Si ya hay instancia, destrúyela antes de re-crear
            if ($.fn.DataTable.isDataTable('#tabla')) {
                $('#tabla').DataTable().destroy();
            }

            $('#tabla').DataTable({
                paging: true,
                lengthChange: true,
                searching: true,
                ordering: true,
                info: true,
                autoWidth: false,
                responsive: true,
                pagingType: "full_numbers",
                lengthMenu: [[100, 150, -1], [100, 150, "Todo"]],
                language: {
                    sProcessing: "Procesando...",
                    sLengthMenu: "Mostrar _MENU_ registros",
                    sZeroRecords: "No se encontraron resultados",
                    sEmptyTable: "Ningún dato disponible en esta tabla",
                    sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                    sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                    sInfoFiltered: "(filtrado de _MAX_ registros)",
                    sSearch: "Buscar:",
                    oPaginate: {sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior"},
                    oAria: {sSortAscending: ": Orden ascendente", sSortDescending: ": Orden descendente"}
                },
                columnDefs: [{ targets: 'no-exportar', orderable: false, searchable: false }],
                buttons: [Exportar.botonExcel('incidencias')],
                dom:
                    "<'row align-items-center'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                    "<'table-responsive'tr>" +
                    "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
            });

            $('#tabla_length select').addClass('form-control form-control-sm');
            $('#tabla_filter input').addClass('form-control form-control-sm').css('display', 'inline-block');
        }

        // Carga la tabla enviando los filtros (GET)
        function cargarTabla() {
            const params = $.param(Exportar.filtros());

            $('#tablaDatatable').load(rutaTabla + '?' + params, function () {
                initDataTable();
            });
        }

        // Usada tras editar / borrar (mantiene el filtro activo)
        function recargar() {
            cargarTabla();
        }

        function filtrar() {
            const desde = $('#filtro-desde').val();
            const hasta = $('#filtro-hasta').val();

            if (desde && hasta && desde > hasta) {
                toastr.error('La fecha "Desde" no puede ser mayor que "Hasta"');
                return;
            }
            cargarTabla();
        }

        function limpiarFiltro() {
            $('#filtro-desde').val('');
            $('#filtro-hasta').val('');
            $('#filtro-estado, #filtro-nivel, #filtro-usuario').val('');
            $('#filtro-unidad').val('').trigger('change.select2');
            cargarTabla();
        }

        // Primera carga
        $(function () {
            selectConBuscador('#filtro-unidad', 'Todas');
            cargarTabla();
        });

        function informacion(id) {
            openLoading();
            document.getElementById("formulario-editar").reset();

            axios.post('/admin/bitacora/incidencias/informacion', {
                'id': id
            })
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        $('#modalEditar').modal('show');
                        $('#id-editar').val(id);
                        $('#fechahora-nuevo').val(response.data.info.fecha);

                        $('#tipo-nuevo').val(response.data.info.tipo_incidente);
                        $('#sistema-nuevo').val(response.data.info.sistema_afectado);

                        $('#medida-nuevo').val(response.data.info.medida_correctivas);
                        $('#observacion-nuevo').val(response.data.info.observaciones);

                        document.getElementById('select-nivel').value = response.data.info.nivel;

                        const info = response.data.info;
                        // hora en que se registró (fecha_registro = 'YYYY-MM-DD HH:MM:SS')
                        $('#hora-nuevo').val(info.fecha_registro ? String(info.fecha_registro).substring(11, 16) : '');
                        $('#select-estado').val(info.estado);
                        // registros viejos no tienen quién lo tomó: se usa quien lo registró
                        const atendio = info.id_usuario_enproceso || info.id_usuario || '';
                        if (atendio && !$('#select-atendio option[value="' + atendio + '"]').length) {
                            $('#select-atendio').append(new Option(response.data.nombreAtendio || ('Usuario #' + atendio), atendio));
                        }
                        $('#select-atendio').val(atendio);
                        $('#select-unidad').val(info.id_unidad);
                        $('#solicitante-nuevo').val(info.nombre_solicitante || '');
                        $('#rustdesk-nuevo').val(info.rustdesk_id || '');
                        $('#documento-nuevo').val('');
                        $('#documento-quitar').prop('checked', false);
                        if (response.data.urlDocumento) {
                            $('#documento-enlace').attr('href', response.data.urlDocumento);
                            $('#documento-actual').show();
                        } else {
                            $('#documento-actual').hide();
                        }
                        cambioEstadoEditar();

                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch((error) => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function editar() {
            var id = document.getElementById('id-editar').value;
            var fecha = document.getElementById('fechahora-nuevo').value;
            var tipo = document.getElementById('tipo-nuevo').value;
            var sistema = document.getElementById('sistema-nuevo').value;
            var nivel = document.getElementById('select-nivel').value;
            var medida = document.getElementById('medida-nuevo').value;
            var observacion = document.getElementById('observacion-nuevo').value;
            var estado = $('#select-estado').val();
            var atendio = $('#select-atendio').val();
            var unidad = $('#select-unidad').val();

            if (fecha === '') {
                toastr.error('Fecha es requerida');
                return;
            }
            var hora = $('#hora-nuevo').val();
            if (hora === '') {
                toastr.error('Hora es requerida');
                return;
            }
            if (!unidad) {
                toastr.error('Unidad es requerida');
                return;
            }
            if (estado !== '0' && !atendio) {
                toastr.error('Seleccione quién atendió');
                return;
            }

            // adjunto opcional: se valida antes de bloquear el botón
            const archivo = document.getElementById('documento-nuevo').files[0];
            if (archivo && !['image/jpeg', 'image/png', 'application/pdf'].includes(archivo.type)) {
                toastr.error('Formatos permitidos: PNG, JPG o PDF');
                return;
            }
            if (archivo && archivo.size > 5 * 1024 * 1024) {
                toastr.error('El archivo no debe superar los 5 MB');
                return;
            }

            const btnGuardar = document.getElementById('btn-guardar');

            // Desactivar botón al iniciar
            btnGuardar.disabled = true;
            btnGuardar.textContent = 'Guardando...';

            openLoading();
            var formData = new FormData();
            formData.append('id', id);
            formData.append('fecha', fecha);
            formData.append('tipo', tipo);
            formData.append('sistema', sistema);
            formData.append('nivel', nivel);
            formData.append('medida', medida);
            formData.append('observacion', observacion);
            formData.append('hora', hora);
            formData.append('estado', estado);
            formData.append('atendio', atendio || '');
            formData.append('unidad', unidad);
            formData.append('solicitante', $('#solicitante-nuevo').val());
            formData.append('rustdesk', $('#rustdesk-nuevo').val());
            if (archivo) formData.append('documento', archivo);
            formData.append('quitar_documento', $('#documento-quitar').is(':checked') ? '1' : '0');

            axios.post('/admin/bitacora/incidencias/actualizar', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Actualizado correctamente');
                        $('#modalEditar').modal('hide');
                        recargar();
                    } else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch((error) => {
                    toastr.error('Error al registrar');
                    closeLoading();
                })
                .finally(() => {
                    // Reactivar botón al finalizar
                    btnGuardar.disabled = false;
                    btnGuardar.textContent = 'Actualizar';
                });
        }

        // un ticket pendiente no lo atiende nadie todavía
        function cambioEstadoEditar() {
            const pendiente = $('#select-estado').val() === '0';
            if (pendiente) $('#select-atendio').val('');
            $('#select-atendio').prop('disabled', pendiente);
        }

        function modalBorrar(id) {
            Swal.fire({
                title: '¿Borrar?',
                text: "",
                showCancelButton: true,
                confirmButtonColor: '#28a745',
                cancelButtonColor: '#d33',
                cancelButtonText: 'Cancelar',
                confirmButtonText: 'Si'
            }).then((result) => {
                if (result.value) {
                    borrarFila(id);
                }
            })
        }

        function borrarFila(id) {
            openLoading();
            var formData = new FormData();
            formData.append('id', id);

            axios.post('/admin/bitacora/incidencias/borrar', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Borrado correctamente');
                        recargar();
                    } else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch((error) => {
                    toastr.error('Error al registrar');
                    closeLoading();
                });
        }

    </script>

@endsection
