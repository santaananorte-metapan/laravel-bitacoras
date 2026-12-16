/*
 * Botones "PDF" y "Excel" de los listados.
 * - Excel: lo arma DataTables con las filas cargadas (respeta filtros y la búsqueda).
 * - PDF: lo genera el servidor con los mismos filtros de la pantalla.
 * Cada vista define filtrosListado() con sus filtros: { desde, hasta, ... }.
 */
window.Exportar = {
    // Botón Excel (oculto) para el DataTable; se dispara con Exportar.excel()
    botonExcel: function (nombre) {
        return {
            extend: 'excelHtml5',
            className: 'd-none boton-excel',
            title: null,
            filename: function () { return Exportar.nombreArchivo(nombre); },
            exportOptions: {
                columns: ':not(.no-exportar)',
                modifier: { search: 'applied', order: 'applied', page: 'all' },
                format: {
                    body: function (dato, fila, columna, nodo) {
                        // lo marcado con .no-exportar-texto solo se ve en pantalla (p. ej. "Ver adjunto")
                        var copia = $(nodo).clone();
                        copia.find('.no-exportar-texto').remove();
                        return copia.text().replace(/\s+/g, ' ').trim();
                    }
                }
            }
        };
    },

    filtros: function () {
        var filtros = typeof window.filtrosListado === 'function' ? window.filtrosListado() : {};
        var limpios = {};
        $.each(filtros, function (clave, valor) {
            if (valor !== null && valor !== undefined && valor !== '') limpios[clave] = valor;
        });
        return limpios;
    },

    nombreArchivo: function (nombre) {
        var f = Exportar.filtros();
        return nombre + (f.desde || f.hasta ? '_' + (f.desde || 'inicio') + '_' + (f.hasta || 'hoy') : '');
    },

    fechasValidas: function () {
        var f = Exportar.filtros();
        if (f.desde && f.hasta && f.desde > f.hasta) {
            toastr.error('La fecha "Desde" no puede ser mayor que "Hasta"');
            return false;
        }
        return true;
    },

    excel: function () {
        if (!Exportar.fechasValidas()) return;
        if (!$.fn.DataTable.isDataTable('#tabla')) return toastr.info('Espere a que cargue la tabla');
        var tabla = $('#tabla').DataTable();
        if (tabla.rows({ search: 'applied' }).count() === 0) return toastr.warning('No hay registros para exportar');
        tabla.button('.boton-excel').trigger();
    },

    pdf: function (url) {
        if (!Exportar.fechasValidas()) return;
        var params = $.param(Exportar.filtros());
        window.open(url + (params ? '?' + params : ''), '_blank');
    }
};

/*
 * Aviso de "Cargando" sobre la tabla mientras se piden los registros.
 * Se activa solo con las peticiones de las tablas de los listados (/admin/bitacora/lista/.../tabla).
 */
(function () {
    var estilos =
        '#tablaDatatable { position: relative; min-height: 140px; }' +
        '.cargando-tabla { position: absolute; inset: 0; z-index: 5; display: flex; align-items: flex-start; justify-content: center;' +
        '  padding-top: 60px; background: rgba(255, 255, 255, .75); border-radius: .25rem; }' +
        '.cargando-tabla .caja { display: flex; align-items: center; gap: .6rem; background: #fff; padding: .7rem 1.2rem;' +
        '  border-radius: .5rem; box-shadow: 0 2px 10px rgba(16, 24, 40, .12); color: #374151; font-weight: 600; }' +
        '.cargando-tabla .fa-spinner { color: #007bff; font-size: 1.2rem; }';
    $('<style>').text(estilos).appendTo('head');

    var pendientes = 0;

    function esTablaListado(url) {
        return /\/admin\/bitacora\/lista\/[^/?]+\/tabla/.test(url || '');
    }

    function mostrar() {
        var caja = $('#tablaDatatable');
        if (!caja.find('> .cargando-tabla').length) {
            caja.append('<div class="cargando-tabla"><div class="caja"><i class="fas fa-spinner fa-spin"></i> Cargando registros...</div></div>');
        }
        $('#btn-filtrar, [onclick^="aplicarFiltros"], [onclick^="filtrar"]').prop('disabled', true);
    }

    function ocultar() {
        $('#tablaDatatable > .cargando-tabla').remove();
        $('#btn-filtrar, [onclick^="aplicarFiltros"], [onclick^="filtrar"]').prop('disabled', false);
    }

    $(document)
        .ajaxSend(function (e, xhr, opciones) {
            if (!esTablaListado(opciones.url)) return;
            pendientes++;
            mostrar();
        })
        .ajaxComplete(function (e, xhr, opciones) {
            if (!esTablaListado(opciones.url)) return;
            pendientes = Math.max(0, pendientes - 1);
            if (pendientes === 0) ocultar();
        });

    // primera carga: la caja está vacía hasta que llega la tabla
    $(function () {
        if ($('#tablaDatatable').length && !$('#tabla').length) mostrar();
    });
})();

/*
 * Select de filtro con buscador (Select2). Respeta el tamaño del select original (form-control-sm).
 * Uso: selectConBuscador('#filtro-unidad', 'Todas');
 */
window.selectConBuscador = function (selector, textoTodos) {
    var select = $(selector);
    if (!select.length || !$.fn.select2) return;
    var pequeno = select.hasClass('form-control-sm');

    select.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: textoTodos,
        allowClear: false,
        selectionCssClass: pequeno ? 'select2--small' : '',
        dropdownCssClass: pequeno ? 'select2--small' : '',
        language: {
            noResults: function () { return 'No se encontró'; },
            searching: function () { return 'Buscando...'; }
        }
    });

    // el cuadro de búsqueda recibe el foco al abrir
    select.on('select2:open', function () {
        setTimeout(function () {
            var campo = document.querySelector('.select2-container--open .select2-search__field');
            if (campo) { campo.placeholder = 'Buscar...'; campo.focus(); }
        }, 0);
    });
};
