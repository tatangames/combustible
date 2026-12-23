@extends('backend.layouts.app')

@section('title', 'Nueva Factura')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Nueva factura</h1>
            <p class="text-muted mb-0">Registre el consumo de combustible. Se verifica contra el contrato vigente.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.facturav2.listado.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-list mr-1"></i> Listado de facturas
            </a>
        </div>
    </div>
@stop

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <style>
        .seccion-form { font-size: .78rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; margin: 0 0 .75rem; }
        .total-factura { background: #f8fafc; border: 1px solid #eef0f3; border-radius: .5rem; padding: .55rem .9rem; }
        .total-factura small { display: block; color: #6b7280; font-size: .75rem; text-transform: uppercase; letter-spacing: .03em; }
        .total-factura b { font-size: 1.25rem; }

        .saldo-item { padding: .7rem 0; border-top: 1px solid #eef0f3; }
        .saldo-item:first-child { border-top: 0; padding-top: 0; }
        .saldo-item.activo { background: #f5f7ff; margin: 0 -1.25rem; padding-left: 1.25rem; padding-right: 1.25rem; }
        .saldo-item .titulo { font-weight: 600; }
        .saldo-item .fila { display: flex; justify-content: space-between; font-size: .85rem; color: #374151; }
        .saldo-item .progress { height: 6px; margin: .3rem 0 .45rem; }
        .saldo-item .despues { font-size: .8rem; margin-top: .25rem; }
        .leyenda-contrato { font-size: .8rem; color: #6b7280; background: #f8fafc; border-radius: .4rem; padding: .6rem .75rem; }
    </style>
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">
                <div class="row">

                    <!-- Formulario -->
                    <div class="col-lg-7 col-xl-6">
                        <div class="card tarjeta-admin">
                            <div class="card-body">
                                <form id="formulario-nuevo" onsubmit="event.preventDefault(); registrar();">

                                    <p class="seccion-form"><i class="fas fa-file-invoice mr-1"></i> Datos de la factura</p>
                                    <div class="row">
                                        <div class="col-md-6 form-group">
                                            <label for="numfactura-nuevo"># de factura <span class="text-danger">*</span></label>
                                            <input type="text" id="numfactura-nuevo" class="form-control" maxlength="50" autocomplete="off">
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label for="fecha-nuevo">Fecha <span class="text-danger">*</span></label>
                                            <input type="date" id="fecha-nuevo" value="{{ $fechaActual->format('Y-m-d') }}" class="form-control">
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label for="distrito-nuevo">Distrito <span class="text-danger">*</span></label>
                                            <select class="form-control" id="distrito-nuevo">
                                                <option value="0">Seleccionar opción</option>
                                                @foreach($arrayDistritos as $dato)
                                                    <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label for="fondos-nuevo">Tipo de fondos <span class="text-danger">*</span></label>
                                            <select class="form-control" id="fondos-nuevo">
                                                <option value="0">Seleccionar opción</option>
                                                @foreach($arrayTipoFondos as $dato)
                                                    <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label for="lugarllenado-nuevo">Lugar de llenado <span class="text-danger">*</span></label>
                                            <select class="form-control" id="lugarllenado-nuevo">
                                                <option value="0">Seleccionar opción</option>
                                                @foreach($arrayLugarLlenado as $dato)
                                                    <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <hr class="mt-1">

                                    <p class="seccion-form"><i class="fas fa-gas-pump mr-1"></i> Consumo</p>
                                    <div class="row">
                                        <div class="col-md-6 form-group">
                                            <label for="equipo-nuevo">Equipo <span class="text-danger">*</span></label>
                                            <select class="form-control" id="equipo-nuevo">
                                                <option value="0">Seleccionar opción</option>
                                                @foreach($arrayEquipos as $dato)
                                                    <option value="{{ $dato->id }}">{{ $dato->nombre }}{{ $dato->placa ? ' — ' . $dato->placa : '' }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6 form-group">
                                            <label for="producto-nuevo">Producto <span class="text-danger">*</span></label>
                                            <select class="form-control" id="producto-nuevo">
                                                @foreach($arrayCombus as $dato)
                                                    <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label for="galones-nuevo"># Galones <span class="text-danger">*</span> <span class="text-muted font-weight-normal small">(máx. 3 decimales)</span></label>
                                            <input type="number" id="galones-nuevo" step="0.001" min="0" class="form-control" autocomplete="off">
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label for="precio-nuevo">Precio unitario ($) <span class="text-danger">*</span> <span class="text-muted font-weight-normal small">(máx. 2 decimales)</span></label>
                                            <input type="number" id="precio-nuevo" step="0.01" min="0" class="form-control" autocomplete="off">
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label>&nbsp;</label>
                                            <div class="total-factura">
                                                <small>Total de la factura</small>
                                                <b id="total-factura">$0.00</b>
                                            </div>
                                        </div>
                                        <div class="col-md-4 form-group">
                                            <label for="km-nuevo">KM <span class="text-muted font-weight-normal">(opcional)</span></label>
                                            <input type="text" id="km-nuevo" maxlength="15" class="form-control" autocomplete="off">
                                        </div>
                                        <div class="col-md-8 form-group">
                                            <label for="descripcion-nuevo">Descripción <span class="text-muted font-weight-normal">(opcional)</span></label>
                                            <input type="text" id="descripcion-nuevo" maxlength="800" class="form-control" autocomplete="off">
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-end">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-save mr-1"></i> Registrar factura
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Contrato vigente -->
                    <div class="col-lg-5 col-xl-4">
                        <div class="card tarjeta-admin">
                            <div class="card-header d-flex align-items-center">
                                <h3 class="card-title mb-0"><i class="fas fa-file-contract mr-1 text-primary"></i> Contrato vigente</h3>
                            </div>
                            <div class="card-body" id="panel-contrato">
                                <div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i></div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </section>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>
        const rutaSaldo = "{{ url('/admin/facturav2/saldo-contrato') }}";
        const rutaContratos = "{{ route('admin.contratos.index') }}";
        let datosContrato = null;   // respuesta de saldo-contrato

        const fmtNum = (n, d) => Number(n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
        const fmtGal = n => fmtNum(n, 2);
        const fmtDin = n => '$' + fmtNum(n, 2);
        const escapar = t => $('<div>').text(t == null ? '' : t).html();

        $(document).ready(function () {
            $('#equipo-nuevo').select2({
                theme: "bootstrap-5",
                language: { noResults: function () { return "Búsqueda no encontrada"; } }
            });

            $('#producto-nuevo, #fecha-nuevo').on('change', pintarContrato);
            $('#galones-nuevo, #precio-nuevo').on('input', function () { actualizarTotal(); pintarContrato(); });

            cargarSaldo();
        });

        function valorFactura() {
            var galones = parseFloat($('#galones-nuevo').val()) || 0;
            var precio = parseFloat($('#precio-nuevo').val()) || 0;
            return { galones: galones, total: Math.round(galones * precio * 100) / 100 };
        }

        function actualizarTotal() {
            $('#total-factura').text(fmtDin(valorFactura().total));
        }

        function cargarSaldo() {
            axios.get(rutaSaldo)
                .then(function (r) { datosContrato = r.data; pintarContrato(); })
                .catch(function () {
                    $('#panel-contrato').html('<div class="text-danger small">No se pudo cargar el saldo del contrato.</div>');
                });
        }

        // Dibuja la leyenda y el saldo por combustible; resalta el producto elegido
        // y muestra cuánto quedaría después de esta factura
        function pintarContrato() {
            if (!datosContrato) return;
            var panel = $('#panel-contrato');
            var c = datosContrato.contrato;

            if (!c) {
                panel.html(
                    '<div class="leyenda-contrato">' +
                    '<i class="fas fa-info-circle mr-1"></i>No hay un contrato vigente seleccionado, así que las facturas se registran <b>sin verificar</b> galonaje ni monto.' +
                    '<div class="mt-2"><a href="' + rutaContratos + '">Elegir el contrato vigente en Contratos</a></div></div>');
                return;
            }

            var producto = parseInt($('#producto-nuevo').val());
            var fecha = $('#fecha-nuevo').val();
            var dentro = fecha >= c.fecha_desde && fecha <= c.fecha_hasta;
            var factura = valorFactura();

            var html =
                '<div class="mb-2"><span class="celda-nombre font-weight-bold">' + escapar(c.proceso_ref) + '</span>' +
                '<div class="small text-muted">' + escapar(c.proveedor) + '</div>' +
                '<div class="small text-muted">Vigencia: ' + c.desde + ' al ' + c.hasta + '</div></div>' +
                '<div class="leyenda-contrato mb-3"><i class="fas fa-info-circle mr-1"></i>' +
                'Al registrar se verifica que el contrato todavía tenga <b>galones</b> y <b>monto</b> suficientes para el combustible de la factura. ' +
                'Si no alcanza, se le avisará y podrá decidir si la registra de todos modos.</div>';

            if (!dentro) {
                html += '<div class="alert alert-light border small py-2"><i class="fas fa-calendar-times mr-1 text-warning"></i>' +
                    'La fecha de la factura está fuera de la vigencia del contrato: no se descuenta de este contrato ni se verifica.</div>';
            }

            var lineaProducto = null;
            datosContrato.saldo.forEach(function (s) {
                var activo = s.id_combustible === producto;
                if (activo) lineaProducto = s;

                var pct = Math.min(100, Math.max(0, s.tiene_monto ? s.porcentaje_dinero : s.porcentaje));
                var color = pct >= 90 ? 'bg-danger' : (pct >= 75 ? 'bg-warning' : 'bg-success');

                html += '<div class="saldo-item' + (activo ? ' activo' : '') + '">' +
                    '<div class="fila"><span class="titulo">' + escapar(s.combustible) + (activo ? ' <span class="badge badge-primary">esta factura</span>' : '') + '</span>' +
                    '<span class="text-muted">' + fmtNum(pct, 1) + '% usado</span></div>' +
                    '<div class="progress"><div class="progress-bar ' + color + '" style="width:' + pct + '%"></div></div>' +
                    '<div class="fila"><span>Quedan</span><b class="' + (s.restante <= 0 ? 'text-danger' : '') + '">' + fmtGal(s.restante) + ' gal</b></div>' +
                    '<div class="fila"><span>Monto restante</span>' + (s.tiene_monto
                        ? '<b class="' + (s.dinero_restante <= 0 ? 'text-danger' : '') + '">' + fmtDin(s.dinero_restante) + '</b>'
                        : '<span class="text-muted">sin monto registrado</span>') + '</div>';

                if (activo && dentro && (factura.galones > 0 || factura.total > 0)) {
                    var quedanGal = s.restante - factura.galones;
                    var quedanDin = s.tiene_monto ? s.dinero_restante - factura.total : null;
                    var excede = quedanGal < 0 || (quedanDin !== null && quedanDin < 0);
                    html += '<div class="despues ' + (excede ? 'text-danger font-weight-bold' : 'text-primary') + '">' +
                        '<i class="fas ' + (excede ? 'fa-exclamation-triangle' : 'fa-arrow-right') + ' mr-1"></i>' +
                        'Después de esta factura: ' + fmtGal(quedanGal) + ' gal' + (quedanDin !== null ? ' · ' + fmtDin(quedanDin) : '') +
                        (excede ? '<br>No alcanza el contrato' : '') + '</div>';
                }
                html += '</div>';
            });

            if (!lineaProducto && datosContrato.saldo.length > 0 && dentro) {
                html += '<div class="alert alert-light border small py-2 mt-2"><i class="fas fa-exclamation-triangle text-warning mr-1"></i>' +
                    'El combustible elegido no está en este contrato.</div>';
            }
            if (datosContrato.saldo.length === 0) {
                html += '<div class="text-muted small">El contrato todavía no tiene líneas de detalle.</div>';
            }

            panel.html(html);
        }

        function registrar(forzar) {
            var numfactura         = $('#numfactura-nuevo').val().trim();
            var equipo             = $('#equipo-nuevo').val();
            var producto           = $('#producto-nuevo').val();
            var fecha              = $('#fecha-nuevo').val();
            var galones            = $('#galones-nuevo').val();
            var unitario           = $('#precio-nuevo').val();
            var km                 = $('#km-nuevo').val();
            var descripcion        = $('#descripcion-nuevo').val();
            var selectFondos       = $('#fondos-nuevo').val();
            var selectDistritos    = $('#distrito-nuevo').val();
            var selectLugarLlenado = $('#lugarllenado-nuevo').val();

            if (numfactura === '') { toastr.error('# Factura es requerido'); return; }
            if (fecha === '') { toastr.error('Fecha es requerido'); return; }
            if (selectDistritos === '0') { toastr.error('Seleccionar Distrito'); return; }
            if (selectFondos === '0') { toastr.error('Seleccionar Fondos'); return; }
            if (selectLugarLlenado === '0') { toastr.error('Seleccionar Lugar de Llenado'); return; }
            if (equipo == '0') { toastr.error('Seleccionar equipo'); return; }
            if (galones === '' || parseFloat(galones) <= 0) { toastr.error('# de Galones es requerido'); return; }
            if (unitario === '' || parseFloat(unitario) <= 0) { toastr.error('Precio Unitario es requerido'); return; }
            if (!/^\d+(\.\d{1,3})?$/.test(galones)) { toastr.error('# Galones admite máximo 3 decimales'); return; }
            if (!/^\d+(\.\d{1,2})?$/.test(unitario)) { toastr.error('Precio Unitario admite máximo 2 decimales'); return; }

            var formData = new FormData();
            formData.append('numfactura',   numfactura);
            formData.append('fecha',        fecha);
            formData.append('equipo',       equipo);
            formData.append('producto',     producto);
            formData.append('galones',      galones);
            formData.append('unitario',     unitario);
            formData.append('km',           km);
            formData.append('descripcion',  descripcion);
            formData.append('fondos',       selectFondos);
            formData.append('distrito',     selectDistritos);
            formData.append('lugarllenado', selectLugarLlenado);
            if (forzar) formData.append('forzar', 1);

            openLoading();
            axios.post(url + '/facturav2/nuevo', formData)
                .then((response) => {
                    closeLoading();
                    var r = response.data;

                    if (r.success === 1) {
                        toastr.success('Factura registrada');
                        resetear();
                        cargarSaldo();
                    } else if (r.success === 4) {
                        confirmarExceso(r.aviso);
                    } else if (r.success === 0) {
                        toastr.error('Faltan campos para registrar');
                    } else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Error al registrar');
                });
        }

        // El contrato no alcanza (o no tiene ese combustible): se pide confirmación
        function confirmarExceso(a) {
            var detalle;
            if (a.motivo === 'sin_linea') {
                detalle = 'El contrato <b>' + escapar(a.contrato) + '</b> no tiene este combustible.';
            } else {
                detalle = 'El contrato <b>' + escapar(a.contrato) + '</b> no alcanza para esta factura de <b>' + escapar(a.combustible) + '</b>:<ul class="text-left mt-2 mb-0">';
                if (a.falta_galones) detalle += '<li>Factura: ' + fmtGal(a.galones) + ' gal — quedan ' + fmtGal(a.restante) + ' gal</li>';
                if (a.falta_dinero) detalle += '<li>Factura: ' + fmtDin(a.total) + ' — quedan ' + fmtDin(a.dinero_restante) + '</li>';
                detalle += '</ul>';
            }

            Swal.fire({
                title: 'Saldo de contrato insuficiente',
                html: detalle + '<div class="mt-2">¿Desea registrar la factura de todos modos?</div>',
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Registrar de todos modos',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
                focusCancel: true
            }).then(function (r) {
                if (r.value) registrar(true);
            });
        }

        function resetear() {
            $('#equipo-nuevo').val(0).trigger('change');
            $('#galones-nuevo').val('');
            $('#precio-nuevo').val('');
            $('#km-nuevo').val('');
            $('#descripcion-nuevo').val('');
            actualizarTotal();
        }
    </script>
@stop
