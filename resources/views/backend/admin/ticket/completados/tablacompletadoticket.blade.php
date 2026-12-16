@php
    $pendientes = $arrayBitacoraIncidencias->where('estado', 0)->count();
    $enProceso = $arrayBitacoraIncidencias->where('estado', 1)->count();
    $colorNivel = [1 => 'nivel-1', 2 => 'nivel-2', 3 => 'nivel-3'];
@endphp

<table id="tabla" class="table table-bordered table-striped tabla-admin tabla-tickets mb-0"
       data-pendientes="{{ $pendientes }}" data-enproceso="{{ $enProceso }}">
    <thead>
    <tr>
        <th style="width: 70px">Ticket</th>
        <th style="width: 140px">Recibido</th>
        <th style="width: 180px">Unidad</th>
        <th style="min-width: 280px">Problema</th>
        <th style="width: 100px">Nivel</th>
        <th style="width: 130px">Estado</th>
        <th style="width: 170px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($arrayBitacoraIncidencias as $dato)
        <tr>
            <td data-order="{{ $dato->id }}"><span class="numero-ticket">#{{ $dato->id }}</span></td>
            <td data-order="{{ $dato->ordenFecha }}">
                <div>{{ $dato->fechaFormat }}</div>
                <div class="text-muted small">{{ $dato->haceCuanto }}</div>
            </td>
            <td>
                <div class="font-weight-bold">{{ $dato->nombreUnidad ?: 'Sin unidad' }}</div>
                @if($dato->nombre_solicitante)
                    <div class="small mt-1"><i class="fas fa-user mr-1 text-muted"></i>{{ $dato->nombre_solicitante }}</div>
                @endif
                @if($dato->rustdesk_id)
                    <div class="small mt-1" title="ID de RustDesk"><i class="fas fa-laptop mr-1 text-muted"></i>RustDesk: <strong>{{ $dato->rustdesk_id }}</strong></div>
                @endif
            </td>
            <td>
                <div class="texto-problema">{{ $dato->tipo_incidente }}</div>
                @if($dato->sistema_afectado)
                    <div class="text-muted small mt-1"><i class="fas fa-desktop mr-1"></i>{{ $dato->sistema_afectado }}</div>
                @endif
                @if($dato->urlDocumento)
                    <a href="{{ $dato->urlDocumento }}" target="_blank" rel="noopener" class="adjunto small">
                        <i class="fas fa-paperclip mr-1"></i>Ver adjunto
                    </a>
                @endif
            </td>
            <td data-order="{{ $dato->nivel }}">
                <span class="badge badge-pill nivel {{ $colorNivel[$dato->nivel] ?? '' }}">{{ $dato->nivelFormat ?: 'Sin nivel' }}</span>
            </td>
            <td data-search="{{ $dato->estado == 0 ? 'pendiente' : 'en proceso' }}">
                @if($dato->estado == 0)
                    <span class="badge badge-pill estado estado-pendiente"><i class="fas fa-hourglass-half mr-1"></i>Pendiente</span>
                @else
                    <span class="badge badge-pill estado estado-proceso"><i class="fas fa-cog mr-1"></i>En proceso</span>
                    @if($dato->nombreEnProceso)
                        <div class="text-muted small mt-1" title="Lo atiende">{{ $dato->nombreEnProceso }}</div>
                    @endif
                @endif
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-outline-primary btn-tabla" onclick="informacion({{ $dato->id }})" title="Ver y completar la información">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($dato->estado == 0)
                    <button type="button" class="btn btn-primary btn-tabla" onclick="cambiarEstado({{ $dato->id }}, 1)" title="Marcar que usted lo atiende">
                        <i class="fas fa-hand-paper mr-1"></i> Tomar
                    </button>
                @else
                    <button type="button" class="btn btn-success btn-tabla" onclick="cambiarEstado({{ $dato->id }}, 2)" title="Marcar como resuelto">
                        <i class="fas fa-check mr-1"></i> Completar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
