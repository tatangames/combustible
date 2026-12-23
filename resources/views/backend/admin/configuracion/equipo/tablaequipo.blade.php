<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th>Equipo</th>
        <th style="width: 180px">Placa</th>
        <th style="width: 150px">Facturas</th>
        <th style="width: 180px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listado as $dato)
        <tr>
            <td data-order="{{ $dato->nombre }}">
                <div class="celda-icono">
                    <span class="icono-circulo"><i class="fas fa-truck"></i></span>
                    <span class="celda-nombre">{{ $dato->nombre }}</span>
                </div>
            </td>
            <td>
                @if($dato->placa)
                    <span class="celda-codigo">{{ $dato->placa }}</span>
                @else
                    <span class="text-muted">Sin placa</span>
                @endif
            </td>
            <td data-order="{{ $dato->usos }}">
                <span class="badge badge-pill conteo"><i class="fas fa-file-invoice mr-1"></i>{{ $dato->usos }}</span>
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-primary btn-tabla" onclick="informacion({{ $dato->id }})" title="Editar el equipo">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($dato->usos === 0)
                    <button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar({{ $dato->id }}, @js($dato->nombre))" title="Eliminar el equipo">
                        <i class="fas fa-trash-alt mr-1"></i> Eliminar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
