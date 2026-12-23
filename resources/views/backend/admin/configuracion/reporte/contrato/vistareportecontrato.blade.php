@extends('backend.layouts.app')

@section('title', 'Reporte de Contrato')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Acta de Recepción</h1>
        <p class="text-muted mb-0">Genera el acta de recepción de un contrato para un distrito o para todos. Las fechas deben estar dentro de la vigencia del contrato.</p>
    </div>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-7 col-xl-6">
                    <div class="card tarjeta-admin reporte-admin">
                        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-file-signature mr-1 text-muted"></i> Datos del acta</h3></div>
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); reportePdf();">
                            <div class="card-body filtros-admin">
                                <p class="seccion-form">Contrato</p>
                                <div class="form-group">
                                    <label for="select-contrato">Proceso de referencia <span class="text-danger">*</span></label>
                                    <select class="form-control" id="select-contrato" onchange="infoContrato(this)">
                                        <option value="" selected>Seleccionar contrato</option>
                                        @foreach($arrayContrato as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->proceso_ref }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <p class="seccion-form">Periodo</p>
                                <div class="row">
                                    <div class="col-sm-6 form-group mb-2">
                                        <label for="fecha-desde">Desde <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="fecha-desde">
                                    </div>
                                    <div class="col-sm-6 form-group mb-2">
                                        <label for="fecha-hasta">Hasta <span class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="fecha-hasta">
                                    </div>
                                </div>
                                <div class="rapidos mb-3">
                                    <span class="text-muted small mr-1">Rápido:</span>
                                    <button type="button" class="btn btn-light border" onclick="rangoRapido('mes')">Este mes</button>
                                    <button type="button" class="btn btn-light border" onclick="rangoRapido('mesAnterior')">Mes anterior</button>
                                    <button type="button" class="btn btn-light border" onclick="vigenciaCompleta()">Toda la vigencia</button>
                                </div>

                                <p class="seccion-form">Distrito</p>
                                <div class="form-group">
                                    <div class="custom-control custom-switch">
                                        <input type="checkbox" class="custom-control-input" id="check-distritos" onchange="cambiarTodos()">
                                        <label class="custom-control-label" for="check-distritos">Todos los distritos (acta general)</label>
                                    </div>
                                </div>
                                <div class="form-group mb-0" id="bloque-select">
                                    <label for="select-distrito">Distrito</label>
                                    <select class="form-control" id="select-distrito">
                                        @foreach($arrayDistrito as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="button" class="btn btn-success d-none" id="btn-excel" onclick="reporteExcel()"><i class="fas fa-file-excel mr-1"></i> Generar Excel</button>
                                <button type="submit" class="btn btn-danger"><i class="fas fa-file-pdf mr-1"></i> Generar PDF</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="col-lg-5 col-xl-4">
                    <div class="card tarjeta-admin">
                        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-info-circle mr-1 text-muted"></i> Información del contrato</h3></div>
                        <div class="card-body">
                            <p class="text-muted mb-0" id="info-vacia">Seleccione un contrato para ver su proveedor y vigencia.</p>
                            <dl class="ficha-contrato mb-0 d-none" id="info-contrato">
                                <dt>Proveedor</dt>
                                <dd id="proveedor-contrato"></dd>
                                <dt>Proceso</dt>
                                <dd id="proceso-contrato"></dd>
                                <dt>Vigencia</dt>
                                <dd id="vigencia-contrato"></dd>
                            </dl>
                            <input type="hidden" id="fecha-desde-contrato">
                            <input type="hidden" id="fecha-hasta-contrato">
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
    <script src="{{ asset('js/rango-fechas.js') }}?v={{ filemtime(public_path('js/rango-fechas.js')) }}"></script>

    <script>
        // Cada contrato tiene su propio formato de acta (EL ACTA GENERAL DICE: ALCALDIA SANTA ANA NORTE)
        var actas = {
            '1': {
                distrito: "{{ URL::to('admin/reportev2/contrato/info') }}",
                todos: function (desde, hasta, contrato) { return "{{ URL::to('admin/reportev2/contrato/infotodos') }}/" + desde + "/" + hasta + "/" + contrato; }
            },
            '2': {
                distrito: "{{ URL::to('admin/reportev3/contrato') }}",
                todos: function (desde, hasta) { return "{{ URL::to('admin/reportev3/contrato/actageneral') }}/" + desde + "/" + hasta; }
            },
            '3': {
                distrito: "{{ URL::to('admin/reportev4/contrato') }}",
                todos: function (desde, hasta, contrato) { return "{{ URL::to('admin/reportev4/contrato/actageneral') }}/" + desde + "/" + hasta + "/" + contrato; },
                excel: "{{ URL::to('admin/reportev4/contrato/excel') }}"
            }
        };

        // Los contratos nuevos usan el formato actual del acta (el del contrato 3)
        function formatoActa(id) {
            if (id === '') { return null; }
            return actas[id] || actas['3'];
        }

        function fechaTexto(f) {
            if (!f) { return ''; }
            var p = f.split('-');
            return p[2] + '-' + p[1] + '-' + p[0];
        }

        function cambiarTodos() {
            $('#bloque-select').toggleClass('d-none', $('#check-distritos').is(':checked'));
        }

        function vigenciaCompleta() {
            var desde = $('#fecha-desde-contrato').val(), hasta = $('#fecha-hasta-contrato').val();
            if (desde === '') { toastr.info('Primero seleccione un contrato'); return; }
            $('#fecha-desde').val(desde);
            $('#fecha-hasta').val(hasta);
        }

        function infoContrato(e) {
            var id = $(e).val();
            $('#fecha-desde-contrato, #fecha-hasta-contrato').val('');
            $('#info-contrato').addClass('d-none');
            $('#info-vacia').removeClass('d-none');

            $('#btn-excel').toggleClass('d-none', !(formatoActa(id) && formatoActa(id).excel));
            if (id === '') { return; }
            openLoading();

            axios.post(url + '/contratos/informacion', { 'id': id })
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        var c = response.data.info;
                        $('#fecha-desde-contrato').val(c.fecha_desde);
                        $('#fecha-hasta-contrato').val(c.fecha_hasta);
                        $('#proveedor-contrato').text(c.proveedor || '—');
                        $('#proceso-contrato').text(c.nombre_proceso || '—');
                        $('#vigencia-contrato').text(fechaTexto(c.fecha_desde) + ' al ' + fechaTexto(c.fecha_hasta));
                        $('#info-vacia').addClass('d-none');
                        $('#info-contrato').removeClass('d-none');

                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        // Valida contrato y fechas; devuelve los datos o null
        function datosActa() {
            var contrato = $('#select-contrato').val();

            if (contrato === '') { toastr.error('Contrato es requerido'); return null; }
            if (!validarRango()) { return null; }

            var desde = $('#fecha-desde').val(), hasta = $('#fecha-hasta').val();
            var desdeContrato = $('#fecha-desde-contrato').val(), hastaContrato = $('#fecha-hasta-contrato').val();

            if (desdeContrato !== '' && desde < desdeContrato) {
                toastr.error('La fecha desde no puede ser menor al inicio del contrato (' + fechaTexto(desdeContrato) + ')');
                return null;
            }
            if (hastaContrato !== '' && hasta > hastaContrato) {
                toastr.error('La fecha hasta no puede ser mayor al fin del contrato (' + fechaTexto(hastaContrato) + ')');
                return null;
            }
            return { contrato: contrato, desde: desde, hasta: hasta, todos: $('#check-distritos').is(':checked'), distrito: $('#select-distrito').val() };
        }

        function reportePdf() {
            var d = datosActa();
            if (!d) { return; }

            if (d.todos) {
                window.open(formatoActa(d.contrato).todos(d.desde, d.hasta, d.contrato));
            } else {
                window.open(formatoActa(d.contrato).distrito + "/" + d.desde + "/" + d.hasta + "/" + d.contrato + "/" + d.distrito);
            }
        }

        function reporteExcel() {
            var d = datosActa();
            if (!d || !formatoActa(d.contrato).excel) { return; }
            window.location.href = formatoActa(d.contrato).excel + "/" + d.desde + "/" + d.hasta + "/" + d.contrato + "/" + (d.todos ? 0 : d.distrito);
        }
    </script>
@stop
