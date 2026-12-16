<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th>Nombre</th>
        <th style="width: 180px">Usuario</th>
        <th>Correo</th>
        <th style="width: 140px">Rol</th>
        <th style="width: 170px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($usuarios as $dato)
        @php
            $rol = $dato->roles->pluck('name')->implode(', ');
            $iniciales = collect(preg_split('/\s+/u', trim($dato->nombre)))->filter()->take(2)
                ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
        @endphp
        <tr>
            <td data-order="{{ $dato->nombre }}">
                <div class="celda-icono">
                    <span class="icono-circulo iniciales {{ $dato->roles->contains('name', 'admin') ? 'ambar' : '' }}">{{ $iniciales ?: '?' }}</span>
                    <span class="celda-nombre">{{ $dato->nombre }}</span>
                </div>
            </td>
            <td><span class="celda-codigo">{{ $dato->usuario }}</span></td>
            <td>
                @if($dato->email)
                    {{ $dato->email }}
                @else
                    <span class="text-muted small" title="Sin correo no puede recuperar su contraseña">Sin correo</span>
                @endif
            </td>
            <td data-search="{{ $rol }}">
                @if($rol)
                    <span class="badge badge-pill conteo capital"><i class="fas fa-user-shield mr-1"></i>{{ $rol }}</span>
                @else
                    <span class="text-muted small">Sin rol</span>
                @endif
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-primary btn-tabla" onclick="verInformacion({{ $dato->id }})" title="Editar usuario">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($dato->esActual)
                    <span class="btn btn-light btn-tabla bloqueado" title="Es su propia cuenta, no puede eliminarla">
                        <i class="fas fa-lock"></i>
                    </span>
                @elseif($dato->registros > 0)
                    <span class="btn btn-light btn-tabla bloqueado"
                          title="Tiene {{ $dato->registros }} {{ $dato->registros === 1 ? 'registro' : 'registros' }} en el sistema, no se puede eliminar">
                        <i class="fas fa-lock"></i>
                    </span>
                @else
                    <button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar({{ $dato->id }}, @js($dato->nombre))" title="Eliminar usuario">
                        <i class="fas fa-trash-alt mr-1"></i> Eliminar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
