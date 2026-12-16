{{-- Botones PDF / Excel del listado. Uso: @include('backend.admin.partials.botonesexportar', ['tipo' => 'soporte']) --}}
<div class="card-tools botones-exportar">
    <button type="button" class="btn btn-sm btn-light" onclick="Exportar.pdf(@js(url('/admin/bitacora/reporte/' . $tipo . '/pdf')))"
            title="PDF con los filtros aplicados (fechas y demás)">
        <i class="fas fa-file-pdf text-danger mr-1"></i> PDF
    </button>
    <button type="button" class="btn btn-sm btn-light ml-1" onclick="Exportar.excel()"
            title="Excel con las filas que se ven en la tabla (filtros y búsqueda)">
        <i class="fas fa-file-excel text-success mr-1"></i> Excel
    </button>
</div>
