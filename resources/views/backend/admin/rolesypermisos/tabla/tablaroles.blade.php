<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th style="width: 90px">ID</th>
        <th>Rol</th>
        <th style="width: 160px">Permisos</th>
        <th style="width: 160px">Usuarios</th>
        <th style="width: 180px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($roles as $rol)
        <tr>
            <td>{{ $rol->id }}</td>
            <td data-order="{{ $rol->name }}">
                <div class="celda-icono">
                    <span class="icono-circulo"><i class="fas fa-user-shield"></i></span>
                    <span class="celda-nombre capital">{{ $rol->name }}</span>
                </div>
            </td>
            <td data-order="{{ $rol->permissions_count }}">
                <span class="badge badge-pill conteo"><i class="fas fa-key mr-1"></i>{{ $rol->permissions_count }}</span>
            </td>
            <td data-order="{{ $rol->users_count }}">
                <span class="badge badge-pill conteo"><i class="fas fa-users mr-1"></i>{{ $rol->users_count }}</span>
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-primary btn-tabla" onclick="verInformacion({{ $rol->id }})" title="Ver y editar los permisos de este rol">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                <button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar({{ $rol->id }}, @js($rol->name), {{ $rol->users_count }})" title="Eliminar el rol">
                    <i class="fas fa-trash-alt mr-1"></i> Eliminar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
