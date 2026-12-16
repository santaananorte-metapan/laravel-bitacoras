<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th style="width: 90px">ID</th>
        <th>Permiso</th>
        <th>Descripción</th>
        <th style="width: 130px">Roles</th>
        <th style="width: 120px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($permisos as $permiso)
        <tr>
            <td>{{ $permiso->id }}</td>
            <td data-order="{{ $permiso->name }}">
                <div class="celda-icono">
                    <span class="icono-circulo ambar"><i class="fas fa-key"></i></span>
                    <span class="celda-codigo">{{ $permiso->name }}</span>
                </div>
            </td>
            <td>{{ $permiso->description }}</td>
            <td data-order="{{ $permiso->roles_count }}">
                <span class="badge badge-pill conteo"><i class="fas fa-user-shield mr-1"></i>{{ $permiso->roles_count }}</span>
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar({{ $permiso->id }}, @js($permiso->name), {{ $permiso->roles_count }})" title="Eliminar el permiso de todos los roles">
                    <i class="fas fa-trash-alt mr-1"></i> Eliminar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
