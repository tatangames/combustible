@extends('backend.layouts.app')

@section('title', 'Equipos Consolidado')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Equipos Consolidado</h1>
        <p class="text-muted mb-0">Totales por equipo (facturas, galones y monto) en un rango de fechas, en PDF o Excel. Deje "Todos" para no filtrar.</p>
    </div>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8 col-xl-6">
                    <div class="card tarjeta-admin reporte-admin">
                        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-layer-group mr-1 text-muted"></i> Filtros del reporte</h3></div>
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

                                <p class="seccion-form">Filtros</p>
                                <div class="row">
                                    <div class="col-sm-6 form-group mb-0">
                                        <label for="select-distrito">Distrito</label>
                                        <select class="form-control" id="select-distrito">
                                            <option value="0">TODOS</option>
                                            @foreach($arrayDistrito as $dato)
                                                <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-6 form-group mb-0">
                                        <label for="select-fondos">Fondos</label>
                                        <select class="form-control" id="select-fondos">
                                            <option value="0">TODOS</option>
                                            @foreach($arrayFondos as $dato)
                                                <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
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
    <script src="{{ asset('js/rango-fechas.js') }}?v={{ filemtime(public_path('js/rango-fechas.js')) }}"></script>

    <script>
        function limpiar() {
            document.getElementById('formulario-nuevo').reset();
        }

        function parametros() {
            return "/" + $('#fecha-desde').val()
                + "/" + $('#fecha-hasta').val()
                + "/0"
                + "/" + $('#select-distrito').val()
                + "/" + $('#select-fondos').val();
        }

        function reportePdf() {
            if (!validarRango()) { return; }
            window.open("{{ URL::to('/admin/reportev2/generar/equipos/consolidado') }}" + parametros());
        }

        function reporteExcel() {
            if (!validarRango()) { return; }
            window.location.href = "{{ URL::to('/admin/reportev2/excel/equipos/consolidado') }}" + parametros();
        }
    </script>
@stop
