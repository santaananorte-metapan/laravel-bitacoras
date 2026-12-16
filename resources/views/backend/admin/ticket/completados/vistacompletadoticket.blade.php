@extends('adminlte::page')

@section('title', 'Incidencias por revisar')

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Incidencias por revisar</h1>
        <p class="text-muted mb-0">Tickets que llegan desde la página de soporte. Tómelos, complete la información y márquelos como completados.</p>
    </div>
@stop

@section('plugins.Datatables', true)
@section('plugins.DatatablesPlugins', true)
@section('plugins.Sweetalert2', true)

@include('backend.urlglobal')

@section('content_top_nav_right')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet"/>

    <li class="nav-item">
        <span class="nav-link text-dark">
            <i class="fas fa-user-circle mr-1"></i>
            {{ Auth::guard('admin')->user()->nombre }}
        </span>
    </li>
@endsection

@section('css')
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <link href="{{ asset('css/formularios-admin.css') }}?v={{ filemtime(public_path('css/formularios-admin.css')) }}" rel="stylesheet">
    <style>
        /* Contadores */
        .resumen { display: flex; flex-wrap: wrap; gap: .75rem; margin-bottom: 1rem; }
        .resumen .dato { display: flex; align-items: center; gap: .75rem; background: #fff; border-radius: .6rem; padding: .75rem 1.1rem;
            box-shadow: 0 1px 3px rgba(16, 24, 40, .08); min-width: 190px; }
        .resumen .dato i { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
        .resumen .dato .numero { font-size: 1.5rem; font-weight: 700; line-height: 1; }
        .resumen .dato .texto { color: #6b7280; font-size: .85rem; }
        .resumen .pendiente i { background: #fef3c7; color: #d97706; }
        .resumen .proceso i { background: #e0e7ff; color: #4f5bff; }

        /* Auto-actualizar */
        .auto-actualizar { display: flex; align-items: center; gap: .6rem; font-size: .85rem; color: #6b7280; }
        .auto-actualizar .barra { width: 90px; height: 4px; background: #e5e7eb; border-radius: 2px; overflow: hidden; }
        .auto-actualizar .barra div { height: 100%; background: #16a34a; width: 100%; transition: width 1s linear; }
        .auto-actualizar.pausado .barra div { background: #9ca3af; }
        .auto-actualizar select { width: auto; }

        /* Filtro por estado */
        .filtro-estado .btn { font-size: .82rem; padding: .25rem .7rem; }

        /* Tabla */
        .tabla-tickets .numero-ticket { font-weight: 700; color: #4f5bff; }
        .tabla-tickets .texto-problema { white-space: pre-line; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; }
        .tabla-tickets .adjunto { display: inline-block; margin-top: .3rem; }
        .tabla-tickets .nivel, .tabla-tickets .estado { font-size: .8rem; font-weight: 600; padding: .35em .75em; }
        .tabla-tickets .nivel-1 { background: #dcfce7; color: #15803d; }
        .tabla-tickets .nivel-2 { background: #fef3c7; color: #b45309; }
        .tabla-tickets .nivel-3 { background: #fee2e2; color: #b91c1c; }
        .tabla-tickets .estado-pendiente { background: #fef3c7; color: #b45309; }
        .tabla-tickets .estado-proceso { background: #e0e7ff; color: #3730a3; }
    </style>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="resumen">
                <div class="dato pendiente">
                    <i class="fas fa-hourglass-half"></i>
                    <div><div class="numero" id="num-pendientes">–</div><div class="texto">Pendientes</div></div>
                </div>
                <div class="dato proceso">
                    <i class="fas fa-cog"></i>
                    <div><div class="numero" id="num-proceso">–</div><div class="texto">En proceso</div></div>
                </div>
            </div>

            <div class="card tarjeta-admin">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between" style="gap: .75rem">
                    <div class="d-flex align-items-center flex-wrap" style="gap: .75rem">
                        <h3 class="card-title mb-0">Tickets abiertos</h3>
                        <div class="btn-group btn-group-toggle filtro-estado" id="filtro-estado">
                            <button type="button" class="btn btn-outline-secondary active" data-estado="">Todos</button>
                            <button type="button" class="btn btn-outline-secondary" data-estado="pendiente">Pendientes</button>
                            <button type="button" class="btn btn-outline-secondary" data-estado="en proceso">En proceso</button>
                        </div>
                    </div>
                    <div class="auto-actualizar" id="auto-actualizar">
                        <i class="fas fa-sync-alt"></i>
                        <span>Se actualiza en <strong id="timer-label">30s</strong></span>
                        <div class="barra"><div id="progress-fill"></div></div>
                        <select id="interval-select" class="form-control form-control-sm">
                            <option value="30">30 seg</option>
                            <option value="60">1 min</option>
                            <option value="120">2 min</option>
                            <option value="300">5 min</option>
                        </select>
                        <button type="button" id="btn-pause" class="btn btn-sm btn-light" title="Pausar"><i class="fas fa-pause"></i></button>
                        <button type="button" class="btn btn-sm btn-light" onclick="recargar()" title="Actualizar ahora"><i class="fas fa-redo"></i></button>
                    </div>
                </div>
                <div class="card-body">
                    <div id="tablaDatatable">
                        <div class="text-center text-muted p-5"><i class="fas fa-spinner fa-spin"></i> Cargando...</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Modal: completar la información del ticket --}}
    <div class="modal fade" id="modalEditar">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <form id="formulario-editar" onsubmit="event.preventDefault(); editar();" novalidate>
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-shield-virus mr-2 text-primary"></i>Ticket <span id="titulo-ticket"></span></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" id="id-editar">
                        <div class="row">
                            <div class="col-md-5 form-group">
                                <label for="fechahora-nuevo">Fecha <span class="req">*</span></label>
                                <input type="date" class="form-control" id="fechahora-nuevo">
                            </div>
                            <div class="col-md-7 form-group">
                                <label for="sistema-nuevo">Sistema afectado</label>
                                <input type="text" maxlength="3000" class="form-control" id="sistema-nuevo" placeholder="Ejemplo: correo institucional">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="tipo-nuevo">Problema / tipo de incidente</label>
                            <textarea class="form-control" id="tipo-nuevo" rows="3" maxlength="3000"></textarea>
                        </div>

                        <div class="form-group">
                            <label>Nivel <span class="req">*</span></label>
                            <div class="opciones-boton" style="--cols: 3">
                                <input type="radio" name="nivel" id="nivel-1" value="1" class="op-verde">
                                <label for="nivel-1"><i class="fas fa-info"></i><span>Ordinario<small>Poco impacto</small></span></label>

                                <input type="radio" name="nivel" id="nivel-2" value="2" class="op-ambar">
                                <label for="nivel-2"><i class="fas fa-exclamation"></i><span>Relevante<small>Afecta a varios</small></span></label>

                                <input type="radio" name="nivel" id="nivel-3" value="3" class="op-rojo">
                                <label for="nivel-3"><i class="fas fa-radiation"></i><span>Crítico<small>Detiene el servicio</small></span></label>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 form-group mb-md-0">
                                <label for="medida-nuevo">Medidas correctivas</label>
                                <textarea class="form-control" id="medida-nuevo" rows="3" maxlength="3000" placeholder="¿Qué se hizo para resolverlo?"></textarea>
                            </div>
                            <div class="col-md-6 form-group mb-0">
                                <label for="observacion-nuevo">Observaciones</label>
                                <textarea class="form-control" id="observacion-nuevo" rows="3" maxlength="3000" placeholder="Detalles adicionales"></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" id="btn-guardar" class="btn btn-primary">
                            <i class="fas fa-save mr-1"></i> Guardar cambios
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        const RUTA_TABLA = "{{ url('/admin/ticket-incidencias-porrevisar/tabla') }}";
        let filtroEstado = '';
        let guardando = false;

        // Carga la tabla, aplica DataTable y actualiza los contadores
        function recargar() {
            $('#tablaDatatable').load(RUTA_TABLA, function () {
                const tabla = $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[1, 'asc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: 'full_numbers',
                    columnDefs: [{ targets: 6, orderable: false, searchable: false }],
                    lengthMenu: [[25, 50, 100, -1], [25, 50, 100, 'Todo']],
                    language: {
                        sLengthMenu: 'Mostrar _MENU_ registros',
                        sZeroRecords: 'No hay tickets con ese filtro',
                        sEmptyTable: '<i class="fas fa-check-circle text-success mr-1"></i> No hay tickets por revisar',
                        sInfo: 'Mostrando _START_ a _END_ de _TOTAL_ tickets',
                        sInfoEmpty: 'Sin tickets',
                        sInfoFiltered: '(de _MAX_)',
                        sSearch: 'Buscar:',
                        oPaginate: { sFirst: 'Primero', sLast: 'Último', sNext: 'Siguiente', sPrevious: 'Anterior' }
                    },
                    dom:
                        "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "<'table-responsive'tr>" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Unidad, problema, #ticket');

                aplicarFiltro(tabla);
                $('#num-pendientes').text($('#tabla').data('pendientes'));
                $('#num-proceso').text($('#tabla').data('enproceso'));
                reiniciarTemporizador();
            });
        }

        function aplicarFiltro(tabla) {
            tabla = tabla || $('#tabla').DataTable();
            tabla.column(5).search(filtroEstado ? '^' + filtroEstado + '$' : '', true, false).draw();
        }

        $('#filtro-estado').on('click', '.btn', function () {
            $(this).addClass('active').siblings().removeClass('active');
            filtroEstado = $(this).data('estado');
            aplicarFiltro();
        });

        // ---- Auto-actualizar ----
        let total = 30, restante = 30, pausado = false;

        function formatear(s) {
            return s >= 60 ? Math.floor(s / 60) + 'm ' + (s % 60) + 's' : s + 's';
        }
        function hayVentanaAbierta() {
            return $('.modal.show').length > 0 || (window.Swal && Swal.isVisible());
        }
        function reiniciarTemporizador() {
            restante = total;
            $('#progress-fill').css('width', '100%');
            $('#timer-label').text(formatear(total));
        }
        setInterval(function () {
            // No recarga mientras haya una ventana abierta (editar, tomar, completar, cargando)
            if (pausado || hayVentanaAbierta()) return;
            restante--;
            $('#timer-label').text(formatear(Math.max(restante, 0)));
            $('#progress-fill').css('width', Math.round((restante / total) * 100) + '%');
            if (restante <= 0) recargar();
        }, 1000);

        $('#btn-pause').on('click', function () {
            pausado = !pausado;
            $('#auto-actualizar').toggleClass('pausado', pausado);
            $(this).attr('title', pausado ? 'Reanudar' : 'Pausar').find('i').attr('class', pausado ? 'fas fa-play' : 'fas fa-pause');
        });

        $('#interval-select').on('change', function () {
            total = parseInt(this.value, 10);
            reiniciarTemporizador();
        });

        $(recargar);

        // ---- Editar ----
        function informacion(id) {
            openLoading();
            document.getElementById('formulario-editar').reset();

            axios.post('/admin/bitacora/incidencias/informacion', { id: id })
                .then(function (response) {
                    closeLoading();
                    if (response.data.success === 1) {
                        const info = response.data.info;
                        $('#id-editar').val(id);
                        $('#titulo-ticket').text('#' + id);
                        $('#fechahora-nuevo').val(info.fecha);
                        $('#tipo-nuevo').val(info.tipo_incidente);
                        $('#sistema-nuevo').val(info.sistema_afectado);
                        $('#medida-nuevo').val(info.medida_correctivas);
                        $('#observacion-nuevo').val(info.observaciones);
                        $('#nivel-' + (info.nivel || 1)).prop('checked', true);
                        $('#modalEditar').modal('show');
                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch(function () {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function editar() {
            if (guardando) return;

            const fecha = $('#fechahora-nuevo').val();
            if (!fecha) {
                $('#fechahora-nuevo').addClass('is-invalid').trigger('focus');
                return toastr.error('Fecha es requerida');
            }

            const formData = new FormData();
            formData.append('id', $('#id-editar').val());
            formData.append('fecha', fecha);
            formData.append('tipo', $('#tipo-nuevo').val());
            formData.append('sistema', $('#sistema-nuevo').val());
            formData.append('nivel', $('input[name="nivel"]:checked').val());
            formData.append('medida', $('#medida-nuevo').val());
            formData.append('observacion', $('#observacion-nuevo').val());

            guardando = true;
            const boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            axios.post('/admin/ticket-incidencias/actualizar/porrevisar', formData)
                .then(function (response) {
                    if (response.data.success === 1) {
                        toastr.success('Ticket actualizado');
                        $('#modalEditar').modal('hide');
                        recargar();
                    } else {
                        toastr.error('Revise los datos e intente de nuevo');
                    }
                })
                .catch(function () { toastr.error('Error al guardar'); })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar cambios');
                });
        }

        $('#fechahora-nuevo').on('input change', function () { $(this).removeClass('is-invalid'); });

        // ---- Tomar / Completar ----
        function cambiarEstado(id, estado) {
            const completar = estado === 2;
            Swal.fire({
                title: completar ? '¿Completar el ticket #' + id + '?' : '¿Tomar el ticket #' + id + '?',
                html: completar
                    ? 'Saldrá de esta lista y quedará en el listado de incidencias.<br>Revise que la información esté completa.'
                    : 'Quedará como <b>En proceso</b> a su nombre.',
                icon: completar ? 'question' : 'info',
                type: completar ? 'question' : 'info',
                showCancelButton: true,
                confirmButtonText: completar ? 'Sí, completar' : 'Sí, tomarlo',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: completar ? '#16a34a' : '#4f5bff',
                reverseButtons: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    const formData = new FormData();
                    formData.append('id', id);
                    formData.append('estado', estado);
                    return axios.post('/admin/ticket-incidencias/modificar/estado', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo actualizar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success(completar ? 'Ticket completado' : 'Ticket tomado');
                } else if (r.value.success === 2) {
                    toastr.warning('Otra persona ya cambió este ticket; se actualizó la lista');
                } else {
                    toastr.error('No se pudo actualizar');
                }
                recargar();
            });
        }
    </script>
@endsection
