@extends('backend.layouts.app')

@section('title', 'Reporte de Rendimiento')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Reporte de Rendimiento</h1>
        <p class="text-muted mb-0">Kilómetros recorridos por galón de los equipos elegidos, según el KM registrado en cada factura del rango de fechas. En PDF o Excel (con el detalle de cada carga).</p>
    </div>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8 col-xl-6">
                    <div class="card tarjeta-admin reporte-admin">
                        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-tachometer-alt mr-1 text-muted"></i> Filtros del reporte</h3></div>
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); reportePdf();">
                            <div class="card-body filtros-admin">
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
                                    <button type="button" class="btn btn-light border" onclick="rangoRapido('hoy')">Hoy</button>
                                    <button type="button" class="btn btn-light border" onclick="rangoRapido('mes')">Este mes</button>
                                    <button type="button" class="btn btn-light border" onclick="rangoRapido('mesAnterior')">Mes anterior</button>
                                    <button type="button" class="btn btn-light border" onclick="rangoRapido('anio')">Este año</button>
                                </div>

                                <p class="seccion-form">Equipos</p>
                                <div class="form-group mb-0">
                                    <label for="select-equipos">Equipos <span class="text-danger">*</span></label>
                                    <select class="form-control" id="select-equipos" name="equipos[]" multiple>
                                        @foreach($arrayEquipos as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}{{ $dato->placa ? ' — ' . $dato->placa : '' }}</option>
                                        @endforeach
                                    </select>
                                    <div class="ayuda">Puede elegir varios. Escriba el número o la placa para buscar.</div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="button" class="btn btn-light border" onclick="limpiar()"><i class="fas fa-eraser mr-1"></i> Limpiar</button>
                                <button type="button" class="btn btn-success" onclick="reporteExcel()"><i class="fas fa-file-excel mr-1"></i> Generar Excel</button>
                                <button type="submit" class="btn btn-danger"><i class="fas fa-file-pdf mr-1"></i> Generar PDF</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@stop

@section('js')
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/rango-fechas.js') }}?v={{ filemtime(public_path('js/rango-fechas.js')) }}"></script>

    <script>
        $(document).ready(function () {
            $('#select-equipos').select2({
                theme: "bootstrap-5",
                placeholder: 'Seleccione uno o más equipos',
                language: { noResults: function () { return "Búsqueda no encontrada"; } },
                width: '100%'
            });
        });

        function limpiar() {
            document.getElementById('formulario-nuevo').reset();
            $('#select-equipos').val(null).trigger('change');
        }

        function parametros() {
            if (!validarRango()) { return null; }
            var equipos = $('#select-equipos').val();
            if (!equipos || equipos.length === 0) {
                toastr.error('Debe seleccionar al menos un equipo');
                return null;
            }
            return "/" + $('#fecha-desde').val() + "/" + $('#fecha-hasta').val() + "/" + equipos.join(',');
        }

        function reportePdf() {
            var p = parametros();
            if (p) { window.open("{{ URL::to('admin/reporte/pdf/rendimiento') }}" + p); }
        }

        function reporteExcel() {
            var p = parametros();
            if (p) { window.location.href = "{{ URL::to('admin/reporte/excel/rendimiento') }}" + p; }
        }
    </script>
@stop
