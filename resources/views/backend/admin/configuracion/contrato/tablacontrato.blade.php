<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th>Contrato</th>
        <th style="width: 210px">Proveedor</th>
        <th style="width: 170px">Vigencia</th>
        <th style="width: 150px">Galones</th>
        <th style="width: 140px">Monto</th>
        <th style="width: 230px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listado as $dato)
        <tr>
            <td data-order="{{ $dato->proceso_ref }}">
                <div class="celda-icono">
                    <span class="icono-circulo"><i class="fas fa-file-contract"></i></span>
                    <div>
                        <span class="celda-nombre">{{ $dato->proceso_ref }}</span>
                        @if($dato->vigente)
                            <span class="badge badge-pill badge-primary ml-1" title="Las nuevas facturas se verifican contra este contrato">
                                <i class="fas fa-check-circle mr-1"></i>Para facturas
                            </span>
                        @endif
                        @if($dato->aumentos > 0)
                            <span class="badge badge-pill badge-warning ml-1" title="Aumentos registrados">
                                <i class="fas fa-arrow-up mr-1"></i>{{ $dato->aumentos }}
                            </span>
                        @endif
                        <div class="texto-secundario">{{ $dato->nombre_proceso }}</div>
                        @if($dato->orden_compra)
                            <div class="texto-secundario">Orden de compra: {{ $dato->orden_compra }}</div>
                        @endif
                    </div>
                </div>
            </td>
            <td>{{ $dato->proveedor }}</td>
            <td data-order="{{ $dato->fecha_desde }}">
                <div class="text-nowrap">{{ $dato->fechaDesdeFormat }}</div>
                <div class="text-nowrap texto-secundario">al {{ $dato->fechaHastaFormat }}</div>
                @if($dato->enVigencia)
                    <span class="badge badge-success mt-1">En vigencia</span>
                @elseif($dato->vencido)
                    <span class="badge badge-secondary mt-1">Finalizado</span>
                @else
                    <span class="badge badge-info mt-1">Por iniciar</span>
                @endif
            </td>
            <td data-order="{{ $dato->galones }}" class="text-nowrap">
                {{ number_format($dato->galones, 2) }}
                <div class="texto-secundario">{{ $dato->lineas }} {{ $dato->lineas === 1 ? 'línea' : 'líneas' }}</div>
            </td>
            <td data-order="{{ $dato->monto }}" class="text-nowrap">
                @if($dato->monto > 0)
                    ${{ number_format($dato->monto, 2) }}
                @else
                    <span class="text-muted">Sin monto</span>
                @endif
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-info btn-tabla" onclick="infoDetalle({{ $dato->id }})" title="Ver distritos, combustibles y aumentos">
                    <i class="fas fa-list-ul mr-1"></i> Detalle
                </button>
                <button type="button" class="btn btn-primary btn-tabla" onclick="infoEditar({{ $dato->id }})" title="Editar el contrato">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($dato->lineas === 0)
                    <button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar({{ $dato->id }}, @js($dato->proceso_ref))" title="Eliminar el contrato">
                        <i class="fas fa-trash-alt mr-1"></i> Eliminar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
