<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0" data-total="{{ $arrayCronogramas->count() }}">
    <thead>
    <tr>
        <th>Sistema</th>
        <th style="width: 220px">Unidad solicitante</th>
        <th style="width: 120px">Inicio</th>
        <th style="width: 190px">Avance general</th>
        <th style="width: 290px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($arrayCronogramas as $dato)
        @php
            $color = $dato->avanceGeneral >= 100 ? 'bg-success' : ($dato->avanceGeneral >= 50 ? 'bg-primary' : 'bg-warning');
        @endphp
        <tr>
            <td data-order="{{ $dato->nombre }}">
                <div class="celda-icono">
                    <span class="icono-circulo"><i class="fas fa-project-diagram"></i></span>
                    <div>
                        <a href="{{ route('admin.cronogramas.ver', $dato->id) }}" class="celda-nombre text-dark">{{ $dato->nombre }}</a>
                        <div class="text-muted small">{{ $dato->etapas_count }} {{ $dato->etapas_count == 1 ? 'etapa' : 'etapas' }}</div>
                    </div>
                </div>
            </td>
            <td>{{ $dato->nombreUnidad ?: '—' }}</td>
            <td data-order="{{ $dato->fecha_inicio?->format('Y-m-d') }}">{{ $dato->fecha_inicio?->format('d/m/Y') ?? '—' }}</td>
            <td data-order="{{ $dato->avanceGeneral }}">
                <div class="d-flex align-items-center">
                    <div class="progress flex-grow-1 mr-2" style="height: 8px">
                        <div class="progress-bar {{ $color }}" style="width: {{ $dato->avanceGeneral }}%"></div>
                    </div>
                    <span class="font-weight-bold small" style="width: 38px">{{ $dato->avanceGeneral }}%</span>
                </div>
            </td>
            <td class="text-nowrap">
                <a href="{{ route('admin.cronogramas.ver', $dato->id) }}" class="btn btn-primary btn-tabla" title="Ver y editar etapas">
                    <i class="fas fa-pencil-alt mr-1"></i> Abrir
                </a>
                <a href="{{ url('/admin/cronogramas/' . $dato->id . '/pdf') }}" target="_blank" class="btn btn-light btn-tabla" title="Descargar PDF">
                    <i class="fas fa-file-pdf text-danger mr-1"></i> PDF
                </a>
                <a href="{{ url('/admin/cronogramas/' . $dato->id . '/excel') }}" class="btn btn-light btn-tabla" title="Descargar Excel">
                    <i class="fas fa-file-excel text-success mr-1"></i> Excel
                </a>
                <button type="button" class="btn btn-danger btn-tabla" onclick="borrar({{ $dato->id }}, @js($dato->nombre))" title="Eliminar sistema">
                    <i class="fas fa-trash-alt"></i>
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
