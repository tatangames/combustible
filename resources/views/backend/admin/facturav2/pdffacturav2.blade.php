<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: sans-serif; font-size: 8.5pt; color: #111827; }
        h1 { font-size: 14pt; margin: 0 0 2px; }
        .sub { color: #6b7280; font-size: 8pt; margin-bottom: 8px; }
        .resumen td { border: 1px solid #e5e7eb; padding: 5px 9px; }
        .resumen td { vertical-align: top; }
        .resumen b { font-size: 10pt; }
        .resumen .monto { color: #047857; font-weight: bold; }
        table.datos { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.datos th { background: #343a40; color: #fff; padding: 4px 5px; text-align: left; font-size: 8pt; }
        table.datos td { border-bottom: 1px solid #e5e7eb; padding: 3px 5px; vertical-align: top; }
        table.datos tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; white-space: nowrap; }
        .aviso { color: #b45309; margin-top: 6px; }
        tfoot td { font-weight: bold; border-top: 2px solid #343a40; padding: 4px 5px; }
    </style>
</head>
<body>
    <h1>Listado de facturas</h1>
    <div class="sub">
        Sistema de Control de Combustible · Generado el {{ $fechaGenerado }}<br>
        {{ $filtros ? implode(' · ', $filtros) : 'Sin filtros: todas las facturas' }}
    </div>

    <table class="resumen">
        <tr>
            <td>Facturas<br><b>{{ number_format($totales->facturas) }}</b></td>
            @foreach($porProducto as $p)
                <td>{{ $p->producto }}<br>
                    <b>{{ number_format($p->galones, 3) }} gal</b><br>
                    <span class="monto">${{ number_format($p->monto, 2) }}</span></td>
            @endforeach
            <td>Monto total<br><b>${{ number_format($totales->monto, 2) }}</b></td>
        </tr>
    </table>

    @if($recortado)
        <div class="aviso">El PDF muestra las {{ number_format($limite) }} facturas más recientes de {{ number_format($totales->facturas) }}. Los totales sí incluyen todas. Use filtros o exporte a Excel para verlas completas.</div>
    @endif

    <table class="datos">
        <thead>
        <tr>
            <th class="num">#</th>
            <th>Fecha</th>
            <th># Factura</th>
            <th>Equipo</th>
            <th>Producto</th>
            <th>Distrito</th>
            <th>Fondos</th>
            <th>Lugar</th>
            <th class="num">Galones</th>
            <th class="num">Precio</th>
            <th class="num">Total</th>
        </tr>
        </thead>
        <tbody>
        @foreach($listado as $f)
            <tr>
                <td class="num">{{ $loop->iteration }}</td>
                <td>{{ date('d-m-Y', strtotime($f->fecha)) }}</td>
                <td>{{ $f->numero_factura }}</td>
                <td>{{ $f->equipo }}{{ $f->placa ? ' (' . $f->placa . ')' : '' }}</td>
                <td>{{ $f->producto }}</td>
                <td>{{ $f->distrito }}</td>
                <td>{{ $f->fondos }}</td>
                <td>{{ $f->lugar }}</td>
                <td class="num">{{ number_format((float) $f->cantidad, 3) }}</td>
                <td class="num">${{ number_format((float) $f->unitario, 2) }}</td>
                <td class="num">${{ number_format((float) $f->total, 2) }}</td>
            </tr>
        @endforeach
        </tbody>
        <tfoot>
        <tr>
            <td colspan="8">TOTAL ({{ number_format($totales->facturas) }} facturas)</td>
            <td></td>
            <td></td>
            <td class="num">${{ number_format($totales->monto, 2) }}</td>
        </tr>
        </tfoot>
    </table>
</body>
</html>
