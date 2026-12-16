@extends('adminlte::page')

@section('title', 'Cronograma - ' . $sistema->nombre)

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <a href="{{ route('admin.cronogramas.index') }}" class="small text-muted"><i class="fas fa-arrow-left mr-1"></i> Cronogramas</a>
            <h1 class="m-0" id="titulo-sistema">{{ $sistema->nombre }}</h1>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" class="btn btn-light" onclick="descargar('pdf')">
                <i class="fas fa-file-pdf text-danger mr-1"></i> PDF
            </button>
            <button type="button" class="btn btn-light ml-1" onclick="descargar('excel')">
                <i class="fas fa-file-excel text-success mr-1"></i> Excel
            </button>
        </div>
    </div>
@stop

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
        .resumen-avance { display: flex; align-items: center; gap: 1rem; }
        .resumen-avance .anillo { width: 86px; height: 86px; border-radius: 50%; display: grid; place-items: center;
            background: conic-gradient(var(--color) calc(var(--valor) * 1%), #e5e7eb 0); }
        .resumen-avance .anillo span { width: 68px; height: 68px; border-radius: 50%; background: #fff; display: grid; place-items: center;
            font-weight: 700; font-size: 1.2rem; }

        .tabla-etapas { min-width: 1380px; table-layout: fixed; }
        .tabla-etapas thead th { background: #13294b; color: #fff; font-size: .8rem; text-transform: uppercase; letter-spacing: .02em;
            vertical-align: middle; border-color: #0d1d36; white-space: nowrap; }
        .tabla-etapas td { vertical-align: top; padding: .45rem; }
        .tabla-etapas .form-control { font-size: .88rem; }
        .tabla-etapas textarea { resize: vertical; min-height: 38px; }
        .tabla-etapas .input-etapa { font-weight: 600; text-transform: uppercase; }
        .tabla-etapas .avance .progress { height: 5px; margin-top: 6px; }
        .tabla-etapas .acciones .btn { padding: .2rem .45rem; }
        .tabla-etapas tr.vacia td { text-align: center; color: #9ca3af; padding: 2rem; }

        .barra-guardar { position: sticky; bottom: 0; z-index: 10; background: #fff; border-top: 1px solid #e5e7eb;
            padding: .75rem 1.25rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem;
            box-shadow: 0 -4px 12px rgba(16, 24, 40, .06); border-radius: 0 0 .5rem .5rem; }
        .barra-guardar .estado-cambios { color: #b45309; font-size: .88rem; visibility: hidden; }
        .barra-guardar.con-cambios .estado-cambios { visibility: visible; }
    </style>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">

            {{-- Datos del sistema --}}
            <div class="card tarjeta-admin">
                <div class="card-header">
                    <h3 class="card-title mb-0"><i class="fas fa-info-circle mr-2 text-primary"></i>Datos del sistema</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-lg-9">
                            <div class="row">
                                <div class="col-md-12 form-group">
                                    <label for="nombre">Nombre del sistema <span class="text-danger">*</span></label>
                                    <input type="text" maxlength="200" class="form-control" id="nombre" value="{{ $sistema->nombre }}"
                                           style="text-transform: uppercase" autocomplete="off">
                                </div>
                                <div class="col-md-8 form-group">
                                    <label for="unidad">Unidad solicitante</label>
                                    <select class="form-control" id="unidad">
                                        <option value="">Seleccione la unidad</option>
                                        @foreach($arrayUnidades as $unidad)
                                            <option value="{{ $unidad->id }}" @selected($unidad->id == $sistema->id_unidad)>{{ $unidad->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="fecha-inicio">Fecha de inicio</label>
                                    <input type="date" class="form-control" id="fecha-inicio" value="{{ $sistema->fecha_inicio?->format('Y-m-d') }}">
                                </div>
                                <div class="col-md-12 form-group mb-lg-0">
                                    <label for="descripcion">Descripción del sistema</label>
                                    <textarea class="form-control" id="descripcion" rows="2" maxlength="3000">{{ $sistema->descripcion }}</textarea>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 d-flex align-items-center justify-content-lg-center">
                            <div class="resumen-avance">
                                <div class="anillo" id="anillo" style="--valor: 0; --color: #f59e0b"><span id="avance-general">0%</span></div>
                                <div>
                                    <div class="font-weight-bold">Avance general</div>
                                    <div class="text-muted small" id="resumen-etapas"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Etapas --}}
            <div class="card tarjeta-admin mb-0">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <h3 class="card-title mb-0"><i class="fas fa-tasks mr-2 text-primary"></i>Etapas</h3>
                    <button type="button" class="btn btn-sm btn-outline-primary ml-auto" onclick="agregarEtapa()">
                        <i class="fas fa-plus mr-1"></i> Agregar etapa
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-bordered tabla-etapas mb-0">
                            <thead>
                            <tr>
                                <th style="width: 170px">Etapa</th>
                                <th style="width: 250px">Actividades principales</th>
                                <th style="width: 180px">Responsable</th>
                                <th style="width: 150px">Fecha ini.</th>
                                <th style="width: 150px">Fecha fin</th>
                                <th style="width: 100px">Avance (%)</th>
                                <th>Observaciones</th>
                                <th style="width: 110px"></th>
                            </tr>
                            </thead>
                            <tbody id="etapas"></tbody>
                        </table>
                    </div>
                </div>
                <div class="barra-guardar" id="barra-guardar">
                    <span class="estado-cambios"><i class="fas fa-circle mr-1" style="font-size: .5rem"></i> Hay cambios sin guardar</span>
                    <button type="button" class="btn btn-primary ml-auto" id="btn-guardar" onclick="guardar()">
                        <i class="fas fa-save mr-1"></i> Guardar cronograma
                    </button>
                </div>
            </div>
        </div>
    </section>

    <datalist id="lista-personal">
        @foreach($arrayPersonal as $persona)
            <option value="{{ $persona }}">
        @endforeach
    </datalist>

    <template id="plantilla-etapa">
        <tr>
            <td><input type="text" class="form-control input-etapa" data-campo="etapa" maxlength="100" placeholder="Etapa"></td>
            <td><textarea class="form-control" data-campo="actividades" rows="2" maxlength="3000" placeholder="Actividades"></textarea></td>
            <td><input type="text" class="form-control" data-campo="responsable" maxlength="150" list="lista-personal" placeholder="Nombre"></td>
            <td><input type="date" class="form-control" data-campo="fecha_inicio"></td>
            <td><input type="date" class="form-control" data-campo="fecha_fin"></td>
            <td class="avance">
                <input type="number" class="form-control text-center" data-campo="avance" min="0" max="100" step="5" value="0">
                <div class="progress"><div class="progress-bar"></div></div>
            </td>
            <td><textarea class="form-control" data-campo="observaciones" rows="2" maxlength="3000" placeholder="Observaciones"></textarea></td>
            <td class="acciones text-nowrap text-center">
                <button type="button" class="btn btn-light btn-sm" data-mover="-1" title="Subir"><i class="fas fa-arrow-up"></i></button>
                <button type="button" class="btn btn-light btn-sm" data-mover="1" title="Bajar"><i class="fas fa-arrow-down"></i></button>
                <button type="button" class="btn btn-outline-danger btn-sm" data-quitar title="Quitar etapa"><i class="fas fa-trash-alt"></i></button>
            </td>
        </tr>
    </template>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}"></script>
    <script src="{{ asset('js/axios.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}"></script>
    <script>
        const ID_SISTEMA = {{ $sistema->id }};
        const RUTA_BASE = "{{ url('/admin/cronogramas/' . $sistema->id) }}";
        const ETAPAS = @json($etapas);

        let hayCambios = false;
        let guardando = false;

        // ---------- Filas de etapas ----------
        function crearFila(datos) {
            const fila = $(document.getElementById('plantilla-etapa').content.cloneNode(true)).find('tr');
            fila.attr('data-id', datos.id || '');
            fila.find('[data-campo]').each(function () {
                const campo = $(this).data('campo');
                if (datos[campo] !== null && datos[campo] !== undefined) $(this).val(datos[campo]);
            });
            pintarAvance(fila);
            return fila;
        }

        function pintarAvance(fila) {
            const valor = Math.max(0, Math.min(100, parseInt(fila.find('[data-campo="avance"]').val(), 10) || 0));
            const color = valor >= 100 ? 'bg-success' : (valor >= 50 ? 'bg-primary' : 'bg-warning');
            fila.find('.progress-bar').attr('class', 'progress-bar ' + color).css('width', valor + '%');
        }

        function actualizarResumen() {
            const filas = $('#etapas tr[data-id]');
            const valores = filas.map(function () {
                return Math.max(0, Math.min(100, parseInt($(this).find('[data-campo="avance"]').val(), 10) || 0));
            }).get();
            const promedio = valores.length ? Math.round(valores.reduce((a, b) => a + b, 0) / valores.length) : 0;
            const completas = valores.filter(v => v >= 100).length;
            const color = promedio >= 100 ? '#16a34a' : (promedio >= 50 ? '#007bff' : '#f59e0b');

            $('#anillo').css({ '--valor': promedio, '--color': color });
            $('#avance-general').text(promedio + '%');
            $('#resumen-etapas').text(completas + ' de ' + valores.length + (valores.length === 1 ? ' etapa completa' : ' etapas completas'));

            if (!filas.length) {
                $('#etapas').html('<tr class="vacia"><td colspan="8">No hay etapas. Use "Agregar etapa".</td></tr>');
            } else {
                $('#etapas tr.vacia').remove();
            }
        }

        function marcarCambios() {
            hayCambios = true;
            $('#barra-guardar').addClass('con-cambios');
        }

        function agregarEtapa() {
            $('#etapas tr.vacia').remove();
            const fila = crearFila({ id: '', avance: 0 });
            fila.attr('data-id', '');
            $('#etapas').append(fila);
            fila.find('[data-campo="etapa"]').trigger('focus');
            actualizarResumen();
            marcarCambios();
        }

        $('#etapas')
            .on('input change', '[data-campo]', function () {
                if ($(this).data('campo') === 'avance') {
                    pintarAvance($(this).closest('tr'));
                    actualizarResumen();
                }
                $(this).removeClass('is-invalid');
                marcarCambios();
            })
            .on('click', '[data-mover]', function () {
                const fila = $(this).closest('tr');
                if ($(this).data('mover') < 0) fila.prev('tr[data-id]').before(fila);
                else fila.next('tr[data-id]').after(fila);
                marcarCambios();
            })
            .on('click', '[data-quitar]', function () {
                const fila = $(this).closest('tr');
                const nombre = fila.find('[data-campo="etapa"]').val() || 'esta etapa';
                Swal.fire({
                    title: '¿Quitar etapa?',
                    text: 'Se quitará "' + nombre + '" al guardar el cronograma.',
                    type: 'warning',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Quitar',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true
                }).then(function (r) {
                    if (!r.value) return;
                    fila.remove();
                    actualizarResumen();
                    marcarCambios();
                });
            });

        $('#nombre, #fecha-inicio, #descripcion').on('input change', marcarCambios);

        // ---------- Guardar ----------
        function guardar() {
            if (guardando) return;

            const nombre = $('#nombre').val().trim();
            if (!nombre) {
                $('#nombre').addClass('is-invalid').trigger('focus');
                return toastr.error('Escriba el nombre del sistema');
            }

            const etapas = [];
            let error = null;
            $('#etapas tr[data-id]').each(function (i) {
                const fila = $(this);
                const dato = { id: fila.attr('data-id') || null };
                fila.find('[data-campo]').each(function () { dato[$(this).data('campo')] = $(this).val(); });

                if (!dato.etapa.trim() && !error) {
                    fila.find('[data-campo="etapa"]').addClass('is-invalid').trigger('focus');
                    error = 'Escriba el nombre de la etapa ' + (i + 1);
                }
                const avance = parseInt(dato.avance, 10);
                if ((isNaN(avance) || avance < 0 || avance > 100) && !error) {
                    fila.find('[data-campo="avance"]').addClass('is-invalid').trigger('focus');
                    error = 'El avance debe estar entre 0 y 100';
                }
                if (dato.fecha_inicio && dato.fecha_fin && dato.fecha_fin < dato.fecha_inicio && !error) {
                    fila.find('[data-campo="fecha_fin"]').addClass('is-invalid').trigger('focus');
                    error = 'En "' + dato.etapa + '" la fecha fin es anterior a la de inicio';
                }
                dato.avance = isNaN(avance) ? 0 : avance;
                etapas.push(dato);
            });

            if (error) return toastr.error(error);
            if (!etapas.length) return toastr.error('Agregue al menos una etapa');

            guardando = true;
            const boton = $('#btn-guardar').prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i> Guardando...');

            return axios.post(RUTA_BASE + '/guardar', {
                nombre: nombre,
                unidad: $('#unidad').val(),
                fecha_inicio: $('#fecha-inicio').val(),
                descripcion: $('#descripcion').val(),
                etapas: etapas
            })
                .then(function (r) {
                    if (r.data.success === 1) {
                        toastr.success('Cronograma guardado');
                        hayCambios = false;
                        $('#barra-guardar').removeClass('con-cambios');
                        $('#titulo-sistema').text(nombre.toUpperCase());
                        // las etapas nuevas ya traen su id
                        pintarEtapas(r.data.etapas);
                        return;
                    }
                    toastr.error(r.data.mensaje || 'No se pudo guardar');
                })
                .catch(function () { toastr.error('No se pudo guardar'); })
                .finally(function () {
                    guardando = false;
                    boton.prop('disabled', false).html('<i class="fas fa-save mr-1"></i> Guardar cronograma');
                });
        }

        function pintarEtapas(lista) {
            $('#etapas').empty();
            lista.forEach(function (e) { $('#etapas').append(crearFila(e)); });
            actualizarResumen();
        }

        // ---------- PDF / Excel ----------
        function descargar(tipo) {
            const url = RUTA_BASE + '/' + tipo;
            if (!hayCambios) {
                return tipo === 'pdf' ? window.open(url, '_blank') : (window.location.href = url);
            }
            Swal.fire({
                title: 'Hay cambios sin guardar',
                text: 'El ' + (tipo === 'pdf' ? 'PDF' : 'Excel') + ' sale con lo guardado. ¿Guardar primero?',
                type: 'question',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Guardar y descargar',
                cancelButtonText: 'Cancelar',
                reverseButtons: true
            }).then(function (r) {
                if (!r.value) return;
                const ventana = tipo === 'pdf' ? window.open('', '_blank') : null;
                Promise.resolve(guardar()).then(function () {
                    if (hayCambios) { if (ventana) ventana.close(); return; }
                    if (ventana) ventana.location = url; else window.location.href = url;
                });
            });
        }

        // aviso al salir con cambios sin guardar
        window.addEventListener('beforeunload', function (e) {
            if (!hayCambios) return;
            e.preventDefault();
            e.returnValue = '';
        });

        $(function () {
            $('#unidad').select2({
                theme: 'bootstrap-5',
                width: '100%',
                language: { noResults: function () { return 'No se encontró la unidad'; } }
            }).on('change', marcarCambios);

            pintarEtapas(ETAPAS);
        });
    </script>
@endsection
