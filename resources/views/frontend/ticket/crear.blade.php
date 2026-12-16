@extends('frontend.login.layout')

@section('titulo', 'Crear ticket de soporte')

@section('clase_wrap', 'ancho')

@section('contenido')
    <div id="paso-formulario">
        <h1>Crear ticket de soporte</h1> <br>

        <form id="form-ticket" onsubmit="event.preventDefault(); enviarTicket();" novalidate>
            <div class="field">
                <label for="unidad">Unidad<span class="req">*</span></label>
                <select class="input" id="unidad" name="unidad">
                    <option value="">Seleccione su unidad</option>
                    @foreach($unidades as $unidad)
                        <option value="{{ $unidad->id }}">{{ $unidad->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="nombre">Nombre de usuario<span class="req">*</span></label>
                <input type="text" class="input" id="nombre" name="nombre" maxlength="100" autocomplete="off" placeholder="Su nombre">
            </div>

            <div class="field">
                <label for="rustdesk">ID de RustDesk<span class="opcional">Opcional</span></label>
                <input type="text" class="input" id="rustdesk" name="rustdesk" maxlength="30" inputmode="numeric" autocomplete="off" placeholder="Ejemplo: 123 456 789">
                <a class="descarga-soporte" href="https://github.com/rustdesk/rustdesk/releases/download/1.5.5/rustdesk-1.5.5-x86_64.exe" rel="noopener">
                    <i class="fas fa-download"></i> Software para Soporte
                </a>
            </div>

            <div class="field">
                <label for="problema">
                    Describa el problema<span class="req">*</span>
                    <span class="contador"><span id="contador">0</span>/2000</span>
                </label>
                <textarea class="input" id="problema" name="problema" maxlength="2000" placeholder="Ejemplo: la impresora de la oficina no imprime y muestra una luz roja."></textarea>
            </div>

            <div class="field">
                <label for="documento">Foto o documento<span class="opcional">Opcional</span></label>
                <div class="zona-archivo">
                    <input type="file" id="documento" name="documento" accept=".png,.jpg,.jpeg,.pdf" onchange="elegirArchivo(this)">
                    <i class="fas fa-cloud-upload-alt"></i>
                    Toque aquí para adjuntar una captura o foto del problema
                    <small>PNG, JPG o PDF · máximo 5 MB</small>
                </div>
                <div class="archivo-elegido" id="archivo-elegido">
                    <i class="fas fa-paperclip"></i>
                    <span id="archivo-nombre"></span>
                    <button type="button" onclick="quitarArchivo()" aria-label="Quitar archivo"><i class="fas fa-times"></i></button>
                </div>
            </div>

            {{-- Campo trampa contra bots: no se muestra --}}
            <div class="campo-trampa" aria-hidden="true">
                <label for="sitio_web">No llenar</label>
                <input type="text" id="sitio_web" name="sitio_web" tabindex="-1" autocomplete="off">
            </div>

            <button type="submit" class="btn-login" id="btn-enviar">
                <i class="fas fa-paper-plane"></i> Enviar ticket
            </button>
        </form>
    </div>

    <div id="paso-enviado" class="ticket-enviado" style="display:none">
        <div class="icono-ok"><i class="fas fa-check"></i></div>
        <h1>Ticket enviado</h1>
        <p class="hint" style="margin-bottom:8px">El personal de soporte ya fue notificado.</p>
        <div class="numero" id="numero-ticket"></div>
        <button type="button" class="btn-login btn-secundario" onclick="nuevoTicket()">
            <i class="fas fa-plus"></i> Crear otro ticket
        </button>
    </div>
@endsection

@section('lateral')
    @php
        $soporte = [
            ['nombre' => 'Marlon Miranda', 'telefono' => '6995-4720'],
            ['nombre' => 'Marcos Umaña', 'telefono' => '7859-5429'],
            ['nombre' => 'Giovany Rosales',  'telefono' => '7860-9153'],
            ['nombre' => 'Jaime Ventura',  'telefono' => '7861-9879'],
        ];
        $mensaje = rawurlencode('Hola, necesito soporte técnico.');
    @endphp
    <aside class="soporte-lateral">
        <div class="soporte-titulo"><i class="fas fa-headset"></i> Soporte técnico</div>
        <br><br>
        @foreach($soporte as $persona)
            <a class="soporte-contacto" target="_blank" rel="noopener"
               href="https://wa.me/503{{ str_replace('-', '', $persona['telefono']) }}?text={{ $mensaje }}">
                <i class="fab fa-whatsapp"></i>
                <span class="soporte-datos">
                    <span class="soporte-nombre">{{ $persona['nombre'] }}</span>
                    <span class="soporte-telefono">{{ $persona['telefono'] }}</span>
                </span>
                <i class="fas fa-chevron-right soporte-flecha"></i>
            </a>
            <br>
        @endforeach
    </aside>
@endsection

@push('css')
<link href="{{ asset('css/select2.min.css') }}" rel="stylesheet">
<style>
    .select2-container { width: 100% !important; }
    .select2-container--default .select2-selection--single {
        height: 46px; border: 1px solid #d1d5db; border-radius: 8px;
        display: flex; align-items: center; outline: none;
        transition: border-color .15s, box-shadow .15s;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        padding-left: 14px; padding-right: 36px; font-size: 15px; color: #111827; line-height: 46px;
    }
    .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #111827; }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 44px; right: 8px; }
    .select2-container--default.select2-container--open .select2-selection--single,
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #4f5bff; box-shadow: 0 0 0 3px rgba(79, 91, 255, .18);
    }
    .select2-dropdown { border-color: #4f5bff; border-radius: 8px; overflow: hidden; font-family: inherit; }
    .select2-search--dropdown .select2-search__field {
        height: 38px; padding: 0 10px; border: 1px solid #d1d5db !important; border-radius: 6px; font: inherit; outline: none;
    }
    .select2-results__option { padding: 9px 14px; font-size: 15px; }
    .select2-container--default .select2-results__option--highlighted[aria-selected],
    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable { background: #4f5bff; }
    #unidad.is-invalid + .select2-container .select2-selection--single { border-color: #e11d48; }
    .descarga-soporte {
        display: inline-flex; align-items: center; gap: 6px; margin-top: 8px;
        font-size: 14px; font-weight: 600; color: #4f5bff; text-decoration: none;
    }
    .descarga-soporte:hover { text-decoration: underline; }

    /* Soporte técnico: debajo del formulario en pantallas angostas, a la izquierda en las anchas */
    .soporte-lateral {
        width: 100%; margin-top: 24px; padding: 20px; box-sizing: border-box;
        background: #ffffff; border-top: 4px solid #25d366; border-radius: 16px; color: #111827;
        box-shadow: 0 10px 30px rgba(0, 0, 0, .35);
    }
    .soporte-titulo { font-size: 18px; font-weight: 700; color: #111827; display: flex; align-items: center; gap: 8px; }
    .soporte-titulo i { color: #4f5bff; }
    .soporte-texto { margin: 6px 0 14px; font-size: 14px; color: #6b7280; }
    .soporte-contacto {
        display: flex; align-items: center; gap: 12px; padding: 10px 12px; margin-top: 8px;
        border-radius: 10px; background: #f8fafc; border: 1px solid #e5e7eb;
        color: inherit; text-decoration: none; transition: border-color .15s, background .15s;
    }
    .soporte-contacto:hover { border-color: #25d366; background: #f0fdf4; }
    .soporte-contacto .fa-whatsapp { font-size: 26px; color: #25d366; }
    .soporte-datos { display: flex; flex-direction: column; flex: 1; line-height: 1.25; }
    .soporte-nombre { font-weight: 600; color: #111827; font-size: 15px; }
    .soporte-telefono { font-size: 13px; color: #6b7280; }
    .soporte-flecha { font-size: 12px; color: #9ca3af; }
    @media (min-width: 1200px) {
        .soporte-lateral {
            position: fixed; left: 32px; top: 50%; transform: translateY(-50%);
            width: 260px; margin-top: 0;
        }
    }
</style>
@endpush

@push('js')
<script src="{{ asset('js/select2.min.js') }}"></script>
<script>
    const TAMANO_MAXIMO = 5 * 1024 * 1024;
    const TIPOS = ['image/jpeg', 'image/png', 'application/pdf'];

    // La unidad elegida se recuerda en este navegador para la próxima vez
    $(function () {
        var guardada = localStorage.getItem('ticket_unidad');
        if (guardada && $('#unidad option[value="' + guardada + '"]').length) {
            $('#unidad').val(guardada);
        }
        // nombre e ID de RustDesk NO se recuerdan: empiezan vacíos aunque el navegador
        // intente restaurarlos al recargar, y se borra lo que guardaban versiones anteriores
        $('#nombre, #rustdesk').val('');
        localStorage.removeItem('ticket_nombre');
        localStorage.removeItem('ticket_rustdesk');

        $('#unidad').select2({
            placeholder: 'Seleccione su unidad',
            language: {
                noResults: function () { return 'No se encontró la unidad'; },
                searching: function () { return 'Buscando...'; }
            }
        }).on('select2:open', function () {
            var campo = document.querySelector('.select2-container--open .select2-search__field');
            if (campo) { campo.placeholder = 'Buscar unidad...'; campo.focus(); }
        });

        $('#problema').on('input', function () { $('#contador').text(this.value.length); });
        $('#unidad, #nombre, #rustdesk, #problema').on('input change', function () { $(this).removeClass('is-invalid'); });
    });

    function elegirArchivo(input) {
        var archivo = input.files[0];
        if (!archivo) return;
        if (TIPOS.indexOf(archivo.type) === -1) {
            toastr.error('Formatos permitidos: .png .jpg .jpeg .pdf');
            quitarArchivo();
            return;
        }
        if (archivo.size > TAMANO_MAXIMO) {
            toastr.error('El archivo no debe superar los 5 MB');
            quitarArchivo();
            return;
        }
        $('#archivo-nombre').text(archivo.name);
        $('#archivo-elegido').addClass('visible');
    }

    function quitarArchivo() {
        $('#documento').val('');
        $('#archivo-elegido').removeClass('visible');
    }

    function marcar(id, mensaje) {
        var campo = $('#' + id).addClass('is-invalid');
        if (id === 'unidad') campo.select2('open'); else campo.trigger('focus');
        toastr.error(mensaje);
    }

    function enviarTicket() {
        var unidad = $('#unidad').val();
        var nombre = $('#nombre').val().trim();
        var rustdesk = $('#rustdesk').val().trim();
        var problema = $('#problema').val().trim();

        if (!unidad) return marcar('unidad', 'Seleccione su unidad');
        if (!nombre) return marcar('nombre', 'Escriba su nombre');
        if (!problema) return marcar('problema', 'Describa el problema');

        var datos = new FormData();
        datos.append('unidad', unidad);
        datos.append('nombre', nombre);
        datos.append('rustdesk', rustdesk);
        datos.append('problema', problema);
        datos.append('sitio_web', $('#sitio_web').val());
        var archivo = document.getElementById('documento').files[0];
        if (archivo) datos.append('documento', archivo);

        var boton = $('#btn-enviar');
        boton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Enviando...');

        axios.post('{{ route('ticket.publico.guardar') }}', datos, { headers: { 'Accept': 'application/json' } })
            .then(function (r) {
                if (r.data.success === 1) {
                    localStorage.setItem('ticket_unidad', unidad);
                    $('#numero-ticket').text('Ticket #' + r.data.numero);
                    $('#paso-formulario').hide();
                    $('#paso-enviado').show();
                } else {
                    toastr.error('No se pudo enviar el ticket. Intente de nuevo.');
                }
            })
            .catch(function (e) {
                var r = e.response;
                if (r && r.status === 422 && r.data.errors) {
                    var campo = Object.keys(r.data.errors)[0];
                    marcar(campo, r.data.errors[campo][0]);
                } else if (r && r.status === 429) {
                    toastr.error('Envió varios tickets seguidos. Espere un minuto e intente de nuevo.');
                } else if (r && r.status === 419) {
                    toastr.error('La página expiró. Recárguela e intente de nuevo.');
                } else {
                    toastr.error('No se pudo enviar el ticket. Intente de nuevo.');
                }
            })
            .finally(function () {
                boton.prop('disabled', false).html('<i class="fas fa-paper-plane"></i> Enviar ticket');
            });
    }

    function nuevoTicket() {
        $('#nombre, #rustdesk, #problema').val('');
        $('#contador').text('0');
        quitarArchivo();
        $('#paso-enviado').hide();
        $('#paso-formulario').show();
        $('#problema').trigger('focus');
    }
</script>
@endpush
