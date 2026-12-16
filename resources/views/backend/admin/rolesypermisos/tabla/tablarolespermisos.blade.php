<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th style="width: 90px">ID</th>
        <th>Permiso</th>
        <th>Descripción</th>
        <th style="width: 120px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($permisos as $permiso)
        <tr data-permiso-id="{{ $permiso->id }}">
            <td>{{ $permiso->id }}</td>
            <td data-order="{{ $permiso->name }}">
                <div class="celda-icono">
                    <span class="icono-circulo ambar"><i class="fas fa-key"></i></span>
                    <span class="celda-codigo">{{ $permiso->name }}</span>
                </div>
            </td>
            <td>{{ $permiso->description }}</td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar({{ $permiso->id }}, @js($permiso->name))" title="Quitar este permiso del rol">
                    <i class="fas fa-minus-circle mr-1"></i> Quitar
                </button>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
