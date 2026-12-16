@php
    $colorEstado = [0 => 'warning', 1 => 'primary', 2 => 'success'];
    $niveles = [1 => ['success', 'Ordinarios'], 2 => ['warning text-dark', 'Relevantes'], 3 => ['danger', 'Críticos']];
@endphp
<table id="tabla" class="table table-bordered table-striped">
    <thead>
    <tr>
        <th style="width: 9%">Fecha</th>
        <th style="width: 11%">Unidad</th>
        <th style="width: 9%">Usuario</th>
        <th style="width: 8%">Estado</th>
        <th style="width: 13%">Tipo Incidente</th>
        <th style="width: 10%">Sistema Afectado</th>
        <th style="width: 8%">Nivel</th>
        <th style="width: 10%">Atendió</th>
        <th style="width: 11%">Medida Correctiva</th>
        <th style="width: 9%">Observaciones</th>
        <th class="no-exportar" style="width: 5%">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($arrayBitacoraIncidencias as $dato)
        <tr>
            {{-- Usa timestamp para ordenar sin ambigüedad --}}
            <td data-order="{{ $dato->ordenFecha }}">
                {{ $dato->fechaFormat }}
                @if($dato->horaFormat)
                    <div class="text-muted small">{{ $dato->horaFormat }}</div>
                @endif
            </td>
            <td>{{ $dato->nombreUnidad }}</td>
            <td>
                {{ $dato->nombre_solicitante }}
                @if($dato->rustdesk_id)
                    <div class="text-muted small no-exportar-texto"><i class="fas fa-desktop mr-1"></i>{{ $dato->rustdesk_id }}</div>
                @endif
            </td>
            <td data-order="{{ $dato->estado }}">
                <span class="badge bg-{{ $colorEstado[$dato->estado] ?? 'secondary' }}">{{ $dato->estadoFormat ?: 'Desconocido' }}</span>
            </td>
            <td>
                {{ $dato->tipo_incidente }}
                @if($dato->urlDocumento)
                    <div class="no-exportar-texto">
                        <a href="{{ $dato->urlDocumento }}" target="_blank" rel="noopener" class="small">
                            <i class="fas fa-paperclip mr-1"></i>Ver adjunto
                        </a>
                    </div>
                @endif
            </td>
            <td>{{ $dato->sistema_afectado }}</td>
            <td data-order="{{ $dato->nivel }}">
                @php [$color, $texto] = $niveles[$dato->nivel] ?? ['secondary', 'Desconocido']; @endphp
                <span class="badge bg-{{ $color }}">{{ $texto }}</span>
            </td>
            <td>{{ $dato->nombreUsuario }}</td>
            <td>{{ $dato->medida_correctivas }}</td>
            <td>{{ $dato->observaciones }}</td>
            <td>
                <button type="button" class="btn btn-info btn-xs" onclick="informacion({{ $dato->id }})">
                    <i class="fas fa-edit" title="Editar"></i>&nbsp; Editar
                </button>
                <button type="button" class="btn btn-danger btn-xs mt-1" onclick="modalBorrar({{ $dato->id }})">
                    <i class="fas fa-trash-alt" title="Borrar"></i>&nbsp; Borrar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
