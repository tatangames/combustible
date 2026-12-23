<div class="resumen-admin">
    <div class="resumen-item">
        <small>Líneas</small>
        <b>{{ $listado->count() }}</b>
    </div>
    <div class="resumen-item">
        <small>Galonaje total</small>
        <b>{{ number_format($totales['galones'], 2) }}</b>
        @if($totales['galonesAumento'] > 0)
            <div class="extra"><i class="fas fa-arrow-up mr-1"></i>{{ number_format($totales['galonesAumento'], 2) }} por aumentos</div>
        @endif
    </div>
    <div class="resumen-item">
        <small>Monto total</small>
        <b>${{ number_format($totales['monto'], 2) }}</b>
        @if($totales['montoAumento'] > 0)
            <div class="extra"><i class="fas fa-arrow-up mr-1"></i>${{ number_format($totales['montoAumento'], 2) }} por aumentos</div>
        @endif
    </div>
</div>

<table id="tabla" class="table table-bordered table-striped tabla-admin mb-0">
    <thead>
    <tr>
        <th>Distrito</th>
        <th style="width: 130px">Combustible</th>
        <th style="width: 110px">Código</th>
        <th style="width: 170px">Cantidad</th>
        <th style="width: 170px">Monto</th>
        <th style="width: 170px">Opciones</th>
    </tr>
    </thead>
    <tbody>
    @foreach($listado as $dato)
        <tr>
            <td data-order="{{ $dato->nombreDistrito }}">
                <div class="celda-icono">
                    <span class="icono-circulo"><i class="fas fa-map-marker-alt"></i></span>
                    <span class="celda-nombre">{{ $dato->nombreDistrito }}</span>
                </div>
            </td>
            <td>{{ $dato->nombreCombustible }}</td>
            <td>{{ $dato->codigo }}</td>
            <td data-order="{{ $dato->cantidad }}" class="text-nowrap">
                {{ number_format((float) $dato->cantidad, 2) }} <span class="texto-secundario">{{ strtolower($dato->nombreUnidad) }}</span>
                @if($dato->cantidadAumentos > 0)
                    <div class="texto-secundario">Original {{ number_format($dato->cantidad - $dato->cantidadAumentos, 2) }}
                        <span class="text-warning font-weight-bold">+{{ number_format($dato->cantidadAumentos, 2) }}</span></div>
                @endif
            </td>
            <td data-order="{{ $dato->monto }}" class="text-nowrap">
                @if($dato->monto > 0)
                    ${{ number_format((float) $dato->monto, 2) }}
                @else
                    <span class="text-danger" title="Edite la línea para registrar el monto"><i class="fas fa-exclamation-circle mr-1"></i>Sin monto</span>
                @endif
                @if($dato->montoAumentos > 0)
                    <div class="texto-secundario">Original ${{ number_format($dato->monto - $dato->montoAumentos, 2) }}
                        <span class="text-warning font-weight-bold">+${{ number_format($dato->montoAumentos, 2) }}</span></div>
                @endif
            </td>
            <td class="text-nowrap">
                <button type="button" class="btn btn-primary btn-tabla" onclick="infoEditar({{ $dato->id }})" title="Editar la línea">
                    <i class="fas fa-pencil-alt mr-1"></i> Editar
                </button>
                @if($dato->numAumentos == 0)
                    <button type="button" class="btn btn-danger btn-tabla" onclick="infoBorrar({{ $dato->id }}, @js($dato->nombreDistrito . ' - ' . $dato->nombreCombustible))" title="Eliminar la línea">
                        <i class="fas fa-trash-alt mr-1"></i> Eliminar
                    </button>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody>
</table>

{{-- Aumentos: se pintan en su propia tarjeta (fuera de esta tabla) --}}
<template id="plantilla-aumentos">
    @if($aumentos->isEmpty())
        <div class="text-center text-muted py-4">
            <i class="fas fa-arrow-circle-up fa-2x mb-2 d-block"></i>
            Este contrato no tiene aumentos registrados.
        </div>
    @else
        <table class="table table-bordered table-striped tabla-admin mb-0">
            <thead>
            <tr>
                <th style="width: 110px">Fecha</th>
                <th style="width: 230px">Línea</th>
                <th style="width: 150px">Galones</th>
                <th style="width: 150px">Monto</th>
                <th>Descripción</th>
                <th style="width: 100px">Opciones</th>
            </tr>
            </thead>
            <tbody>
            @foreach($aumentos as $a)
                <tr>
                    <td class="text-nowrap">{{ $a->fechaFormat }}</td>
                    <td>{{ $a->nombreDistrito }} <span class="texto-secundario">· {{ $a->nombreCombustible }}</span></td>
                    <td class="text-nowrap">+{{ number_format((float) $a->cantidad, 2) }}</td>
                    <td class="text-nowrap">+${{ number_format((float) $a->monto, 2) }}</td>
                    <td>{{ $a->descripcion }}</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-danger btn-tabla" onclick="borrarAumento({{ $a->id }})" title="Eliminar el aumento y restarlo de la línea">
                            <i class="fas fa-trash-alt mr-1"></i> Eliminar
                        </button>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
</template>

{{-- Opciones para el selector de línea del modal de aumento --}}
<template id="plantilla-lineas">
    @foreach($listado as $dato)
        <option value="{{ $dato->id }}">{{ $dato->nombreDistrito }} — {{ $dato->nombreCombustible }} ({{ number_format((float) $dato->cantidad, 2) }} gal · ${{ number_format((float) $dato->monto, 2) }})</option>
    @endforeach
</template>
