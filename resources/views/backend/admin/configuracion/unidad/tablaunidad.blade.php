<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0" data-total="{{ $arrayUnidades->count() }}">
    <thead>
    <tr>
        <th>Unidad</th>
        <th style="width: 140px">Tickets</th>
        <th style="width: 170px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($arrayUnidades as $dato)
        @php $enUso = $dato->tickets > 0 || $dato->soportes > 0; @endphp
        <tr>
            <td data-order="{{ $dato->nombre }}">
                <div class="celda-icono">
                    <span class="icono-circulo"><i class="fas fa-building"></i></span>
                    <span class="celda-nombre">{{ $dato->nombre }}</span>
                </div>
            </td>
            <td data-order="{{ $dato->tickets }}">
                @if($dato->tickets)
                    <span class="badge badge-pill conteo"><i class="fas fa-ticket-alt mr-1"></i>{{ $dato->tickets }}</span>
                @else
                    <span class="text-muted small">Sin tickets</span>
                @endif
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-primary btn-tabla" onclick="informacion({{ $dato->id }})" title="Editar unidad">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($enUso)
                    <span class="btn btn-light btn-tabla bloqueado"
                          title="Tiene {{ $dato->tickets }} {{ $dato->tickets == 1 ? 'ticket' : 'tickets' }} y {{ $dato->soportes }} {{ $dato->soportes == 1 ? 'soporte' : 'soportes' }}, no se puede eliminar">
                        <i class="fas fa-lock"></i>
                    </span>
                @else
                    <button type="button" class="btn btn-danger btn-tabla" onclick="borrar({{ $dato->id }}, @js($dato->nombre))" title="Eliminar unidad">
                        <i class="fas fa-trash-alt mr-1"></i> Eliminar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
