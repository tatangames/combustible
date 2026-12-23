@extends('backend.layouts.app')

@section('title', 'Dashboard')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <style>
        .fila-totales > [class*="col-"] { padding-left: 5px; padding-right: 5px; }
        .fila-totales .info-box { min-height: 0; padding: .4rem .6rem; margin-bottom: .6rem; }
        .fila-totales .info-box-content { padding: 0; }
        .fila-totales .info-box-text { font-size: .8rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .fila-totales .info-box-number { font-size: 1.05rem; margin-top: .15rem; }
        .fila-totales .info-box-icon { width: 46px; font-size: 1.1rem; margin-right: .6rem; }
        .fila-totales .info-box-content { justify-content: center; }
        #tabla-detalle td, .tabla-consumo th { white-space: nowrap; vertical-align: middle; }
        .tabla-consumo td.num, .tabla-consumo th.num { text-align: right; }
        .tabla-consumo .grupo-gal { background: #f4f6f9; }
        .tabla-consumo .grupo-din { background: #eef7ee; }
        .tabla-consumo tfoot td { font-weight: bold; background: #f8f9fa; }
    </style>
@stop

@section('content')

<section class="content-header">
    <div class="container-fluid"></div>
</section>

<section class="content">
    <div class="container-fluid" style="margin-left: 15px">

        <div class="row">
            <div class="col-md-8">
                <div class="card card-gray-dark">
                    <div class="card-header">
                        <h3 class="card-title">Consumo de Contrato</h3>
                    </div>
                    <div class="card-body">
                        <label>Contrato</label>
                        <select class="form-control" id="select-contrato" onchange="cargarContrato()">
                            <option value="">Seleccionar...</option>
                            @foreach($arrayContratos as $item)
                                <option value="{{ $item->id }}">
                                    {{ $item->proceso_ref }} - {{ $item->proveedor }}
                                    ({{ date('d-m-Y', strtotime($item->fecha_desde)) }} / {{ date('d-m-Y', strtotime($item->fecha_hasta)) }})
                                </option>
                            @endforeach
                        </select>

                        <form class="row mt-3 align-items-end" onsubmit="event.preventDefault(); filtrarFechas();">
                            <div class="col-md-4 form-group mb-md-0">
                                <label for="fecha-desde">Desde (opcional)</label>
                                <input type="date" class="form-control" id="fecha-desde">
                            </div>
                            <div class="col-md-4 form-group mb-md-0">
                                <label for="fecha-hasta">Hasta (opcional)</label>
                                <input type="date" class="form-control" id="fecha-hasta">
                            </div>
                            <div class="col-md-4 form-group mb-0 d-flex">
                                <button type="submit" class="btn btn-primary mr-2"><i class="fas fa-filter mr-1"></i> Filtrar</button>
                                <button type="button" class="btn btn-light border" onclick="limpiarFechas()"><i class="fas fa-eraser mr-1"></i> Limpiar</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div id="contenedor-info" style="display:none">

            <div class="row">
                <div class="col-md-12">
                    <div class="card card-outline card-primary">
                        <div class="card-body">
                            <p><b>Proveedor:</b> <span id="c-proveedor"></span></p>
                            <p><b>Proceso:</b> <span id="c-proceso"></span></p>
                            <p><b>Orden de compra:</b> <span id="c-orden"></span></p>
                            <p><b>Vigencia:</b> <span id="c-vigencia"></span> <span id="c-estado"></span></p>
                            <p><b>Período consultado:</b> <span id="c-periodo"></span></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Galones -->
            <div class="row fila-totales">
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-secondary elevation-1"><i class="fas fa-gas-pump"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Contratado (gal)">Contratado (gal)</span>
                            <span class="info-box-number" id="t-contratado"></span>
                        </div></div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-info elevation-1"><i class="fas fa-calendar-alt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Consumo período (gal)">Consumo período (gal)</span>
                            <span class="info-box-number" id="t-periodo"></span>
                        </div></div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-warning elevation-1"><i class="fas fa-chart-line"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Consumo acumulado (gal)">Consumo acumulado (gal)</span>
                            <span class="info-box-number" id="t-acumulado"></span>
                        </div></div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-success elevation-1"><i class="fas fa-battery-half"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Restante (gal)">Restante (gal)</span>
                            <span class="info-box-number" id="t-restante"></span>
                        </div></div>
                </div>
            </div>

            <!-- Dinero -->
            <div class="row fila-totales">
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-secondary elevation-1"><i class="fas fa-file-contract"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Monto contratado">Monto contratado</span>
                            <span class="info-box-number" id="t-monto"></span>
                        </div></div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-info elevation-1"><i class="fas fa-dollar-sign"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Gastado período">Gastado período</span>
                            <span class="info-box-number" id="t-gastado-periodo"></span>
                        </div></div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-warning elevation-1"><i class="fas fa-receipt"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Gastado acumulado">Gastado acumulado</span>
                            <span class="info-box-number" id="t-gastado"></span>
                        </div></div>
                </div>
                <div class="col-lg-3 col-6">
                    <div class="info-box"><span class="info-box-icon bg-success elevation-1"><i class="fas fa-wallet"></i></span>
                        <div class="info-box-content">
                            <span class="info-box-text" title="Restante $">Restante $</span>
                            <span class="info-box-number" id="t-restante-dinero"></span>
                        </div></div>
                </div>
            </div>

            <!-- Avance del monto -->
            <div class="row" id="fila-avance">
                <div class="col-md-12">
                    <div class="card"><div class="card-body py-2">
                        <div class="d-flex justify-content-between small mb-1">
                            <span><b>Ejecución del monto</b></span>
                            <span id="t-avance-texto"></span>
                        </div>
                        <div class="progress" style="height: 14px;">
                            <div class="progress-bar" id="t-avance-barra" role="progressbar" style="width:0%"></div>
                        </div>
                    </div></div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="card">
                        <div class="card-body table-responsive p-0">
                            <table class="table table-bordered table-hover table-sm tabla-consumo mb-0">
                                <thead>
                                <tr>
                                    <th rowspan="2" class="align-middle">Combustible</th>
                                    <th colspan="4" class="text-center grupo-gal">Galones</th>
                                    <th colspan="4" class="text-center grupo-din">Dinero ($)</th>
                                    <th rowspan="2" class="align-middle text-center">% Uso<br><small>gal / $</small></th>
                                </tr>
                                <tr>
                                    <th class="num grupo-gal">Contratado</th>
                                    <th class="num grupo-gal">Período</th>
                                    <th class="num grupo-gal">Acumulado</th>
                                    <th class="num grupo-gal">Restante</th>
                                    <th class="num grupo-din">Contratado</th>
                                    <th class="num grupo-din">Período</th>
                                    <th class="num grupo-din">Acumulado</th>
                                    <th class="num grupo-din">Restante</th>
                                </tr>
                                </thead>
                                <tbody id="tabla-detalle"></tbody>
                                <tfoot id="tabla-totales"></tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

@stop
@section('js')

    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>

        function formato(n, decimales){
            return Number(n).toLocaleString('en-US', {
                minimumFractionDigits: decimales,
                maximumFractionDigits: decimales
            });
        }

        function dinero(n){
            n = Number(n);
            return (n < 0 ? '-$' : '$') + formato(Math.abs(n), 2);
        }

        function colorPct(p){
            return p >= 90 ? 'badge-danger' : (p >= 70 ? 'badge-warning' : 'badge-success');
        }

        // Las fechas solo se aplican al pulsar Filtrar
        function filtrarFechas(){
            var desde = document.getElementById('fecha-desde').value;
            var hasta = document.getElementById('fecha-hasta').value;

            if(document.getElementById('select-contrato').value === ''){
                toastr.error('Seleccione un contrato');
                return;
            }
            if(desde !== '' && hasta !== '' && hasta < desde){
                toastr.error('La fecha hasta no puede ser menor que la fecha desde');
                return;
            }
            cargarContrato();
        }

        function limpiarFechas(){
            document.getElementById('fecha-desde').value = '';
            document.getElementById('fecha-hasta').value = '';
            cargarContrato();
        }

        function cargarContrato(){
            var id = document.getElementById('select-contrato').value;

            if(id === ''){
                document.getElementById('contenedor-info').style.display = 'none';
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('id', id);
            formData.append('desde', document.getElementById('fecha-desde').value);
            formData.append('hasta', document.getElementById('fecha-hasta').value);

            axios.post(url+'/dashboard/info', formData)
                .then((response) => {
                    closeLoading();

                    if(response.data.success !== 1){
                        toastr.error('Error al cargar');
                        return;
                    }

                    var c = response.data.contrato;
                    var t = response.data.totales;

                    document.getElementById('c-proveedor').textContent = c.proveedor ?? '';
                    document.getElementById('c-proceso').textContent   = (c.proceso_ref ?? '') + ' - ' + (c.nombre_proceso ?? '');
                    document.getElementById('c-orden').textContent     = c.orden_compra ?? '';
                    document.getElementById('c-vigencia').textContent  = c.fecha_desde + ' al ' + c.fecha_hasta;
                    document.getElementById('c-periodo').textContent   = c.rango_ini + ' al ' + c.rango_fin;
                    document.getElementById('c-estado').innerHTML = c.vigente
                        ? '<span class="badge badge-success">Vigente</span>'
                        : '<span class="badge badge-danger">Vencido</span>';

                    document.getElementById('t-contratado').textContent = formato(t.contratado, 3);
                    document.getElementById('t-periodo').textContent    = formato(t.periodo, 3);
                    document.getElementById('t-acumulado').textContent  = formato(t.acumulado, 3);
                    document.getElementById('t-restante').textContent   = formato(t.restante, 3);
                    document.getElementById('t-monto').textContent      = t.monto_contratado > 0 ? dinero(t.monto_contratado) : '-';
                    document.getElementById('t-gastado-periodo').textContent = dinero(t.dinero_periodo);
                    document.getElementById('t-gastado').textContent    = dinero(t.dinero_acumulado);
                    document.getElementById('t-restante-dinero').textContent = dinero(t.dinero_restante);

                    // Barra de ejecución del monto
                    var filaAvance = document.getElementById('fila-avance');
                    if(t.monto_contratado > 0){
                        var pct = t.porcentaje_dinero;
                        var barra = document.getElementById('t-avance-barra');
                        barra.style.width = Math.min(pct, 100) + '%';
                        barra.className = 'progress-bar ' + colorPct(pct).replace('badge-', 'bg-');
                        document.getElementById('t-avance-texto').textContent =
                            dinero(t.dinero_acumulado) + ' de ' + dinero(t.monto_contratado) + ' (' + pct + '%)';
                        filaAvance.style.display = '';
                    }else{
                        filaAvance.style.display = 'none';
                    }

                    var filas = '';
                    response.data.detalle.forEach(function(f){
                        var rojoGal = f.restante < 0 ? ' text-danger font-weight-bold' : '';
                        var rojoDin = (f.dinero_restante !== null && f.dinero_restante < 0) ? ' text-danger font-weight-bold' : '';

                        var celdaRestanteDin;
                        if(f.dinero_restante === null){
                            celdaRestanteDin = '<td class="num">-</td>';
                        }else if(f.tiene_monto){
                            celdaRestanteDin = '<td class="num' + rojoDin + '">' + dinero(f.dinero_restante) + '</td>';
                        }else{
                            // Sin monto registrado: estimado con último precio
                            celdaRestanteDin = '<td class="num text-muted' + rojoDin + '" title="Estimado con precio ref.: $' +
                                formato(f.precio_ref, 2) + '">~' + dinero(f.dinero_restante) + '</td>';
                        }

                        var badgeDin = f.porcentaje_dinero === null
                            ? '<span class="badge badge-light">-</span>'
                            : '<span class="badge ' + colorPct(f.porcentaje_dinero) + '">' + f.porcentaje_dinero + '%</span>';

                        filas += '<tr>' +
                            '<td><b>' + f.combustible + '</b></td>' +
                            '<td class="num">' + formato(f.contratado, 3) + '</td>' +
                            '<td class="num">' + formato(f.consumo_periodo, 3) + '</td>' +
                            '<td class="num">' + formato(f.consumo_acum, 3) + '</td>' +
                            '<td class="num' + rojoGal + '">' + formato(f.restante, 3) + '</td>' +
                            '<td class="num">' + (f.tiene_monto ? dinero(f.monto_contratado) : '-') + '</td>' +
                            '<td class="num">' + dinero(f.dinero_periodo) + '</td>' +
                            '<td class="num">' + dinero(f.dinero_acum) + '</td>' +
                            celdaRestanteDin +
                            '<td class="text-center"><span class="badge ' + colorPct(f.porcentaje) + '">' + f.porcentaje + '%</span> ' + badgeDin + '</td>' +
                            '</tr>';
                    });

                    var pctGalTot = t.contratado > 0 ? Math.round((t.acumulado / t.contratado) * 10000) / 100 : 0;
                    document.getElementById('tabla-totales').innerHTML = '<tr>' +
                        '<td>TOTAL</td>' +
                        '<td class="num">' + formato(t.contratado, 3) + '</td>' +
                        '<td class="num">' + formato(t.periodo, 3) + '</td>' +
                        '<td class="num">' + formato(t.acumulado, 3) + '</td>' +
                        '<td class="num">' + formato(t.restante, 3) + '</td>' +
                        '<td class="num">' + (t.monto_contratado > 0 ? dinero(t.monto_contratado) : '-') + '</td>' +
                        '<td class="num">' + dinero(t.dinero_periodo) + '</td>' +
                        '<td class="num">' + dinero(t.dinero_acumulado) + '</td>' +
                        '<td class="num">' + dinero(t.dinero_restante) + '</td>' +
                        '<td class="text-center"><span class="badge ' + colorPct(pctGalTot) + '">' + pctGalTot + '%</span> ' +
                        (t.monto_contratado > 0 ? '<span class="badge ' + colorPct(t.porcentaje_dinero) + '">' + t.porcentaje_dinero + '%</span>' : '') +
                        '</td></tr>';

                    document.getElementById('tabla-detalle').innerHTML = filas;
                    document.getElementById('contenedor-info').style.display = 'block';
                })
                .catch((error) => {
                    closeLoading();
                    toastr.error('Error al cargar');
                });
        }

    </script>

@stop
