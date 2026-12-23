@extends('backend.layouts.app')

@section('title', 'Reporte de Equipos')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Reporte de Equipos</h1>
        <p class="text-muted mb-0">Detalle de las facturas de cada equipo en un rango de fechas, en PDF o Excel. Deje "Todos" para no filtrar.</p>
    </div>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8 col-xl-6">
                    <div class="card tarjeta-admin reporte-admin">
                        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-truck mr-1 text-muted"></i> Filtros del reporte</h3></div>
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
                                    <div class="col-12 form-group">
                                        <label for="select-equipos">Equipo</label>
                                        <select class="form-control" id="select-equipos">
                                            <option value="0">TODOS</option>
                                            @foreach($arrayEquipos as $dato)
                                                <option value="{{ $dato->id }}">{{ $dato->nombre }}{{ $dato->placa ? ' — ' . $dato->placa : '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="select-distrito">Distrito</label>
                                        <select class="form-control" id="select-distrito">
                                            <option value="0">TODOS</option>
                                            @foreach($arrayDistrito as $dato)
                                                <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-6 form-group">
                                        <label for="select-fondos">Fondos</label>
                                        <select class="form-control" id="select-fondos">
                                            <option value="0">TODOS</option>
                                            @foreach($arrayFondos as $dato)
                                                <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-sm-6 form-group mb-0">
                                        <label for="select-lugarllenado">Lugar de llenado</label>
                                        <select class="form-control" id="select-lugarllenado">
                                            <option value="0">TODOS</option>
                                            @foreach($arrayLugarLLenado as $dato)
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
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/rango-fechas.js') }}?v={{ filemtime(public_path('js/rango-fechas.js')) }}"></script>

    <script>
        $(document).ready(function () {
            $('#select-equipos').select2({
                theme: "bootstrap-5",
                language: { noResults: function () { return "Búsqueda no encontrada"; } },
            });
        });

        function limpiar() {
            document.getElementById('formulario-nuevo').reset();
            $('#select-equipos').val('0').trigger('change');
        }

        function parametros() {
            return "/" + $('#fecha-desde').val()
                + "/" + $('#fecha-hasta').val()
                + "/" + $('#select-equipos').val()
                + "/" + $('#select-distrito').val()
                + "/" + $('#select-fondos').val()
                + "/" + $('#select-lugarllenado').val();
        }

        function reportePdf() {
            if (!validarRango()) { return; }
            window.open("{{ URL::to('admin/reportev2/generar/equipos') }}" + parametros());
        }

        function reporteExcel() {
            if (!validarRango()) { return; }
            window.location.href = "{{ URL::to('admin/reportev2/excel/equipos') }}" + parametros();
        }
    </script>
@stop
