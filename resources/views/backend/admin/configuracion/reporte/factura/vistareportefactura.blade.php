@extends('backend.layouts.app')

@section('title', 'Reporte por Factura')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Reporte por Factura</h1>
        <p class="text-muted mb-0">Todas las líneas registradas con un mismo número de factura del proveedor, dentro del año elegido, en PDF o Excel.</p>
    </div>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-lg-8 col-xl-6">
                    <div class="card tarjeta-admin reporte-admin">
                        <div class="card-header"><h3 class="card-title mb-0"><i class="fas fa-file-invoice mr-1 text-muted"></i> Filtros del reporte</h3></div>
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); reportePdf();">
                            <div class="card-body filtros-admin">
                                <p class="seccion-form">Factura</p>
                                <div class="row">
                                    <div class="col-sm-7 form-group">
                                        <label for="numfactura">Número de factura <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="numfactura" autocomplete="off" maxlength="100" placeholder="Ej. 149704">
                                    </div>
                                    <div class="col-sm-5 form-group">
                                        <label for="select-anio">Año</label>
                                        <select class="form-control" id="select-anio">
                                            <option value="1" {{ date('Y') == 2025 ? 'selected' : '' }}>2025</option>
                                            <option value="2" {{ date('Y') == 2026 ? 'selected' : '' }}>2026</option>
                                            <option value="3" {{ date('Y') == 2027 ? 'selected' : '' }}>2027</option>
                                        </select>
                                    </div>
                                </div>

                                <p class="seccion-form">Filtros</p>
                                <div class="row">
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
                                            @foreach($arrayLugarLlenado as $dato)
                                                <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="button" class="btn btn-light border" onclick="document.getElementById('formulario-nuevo').reset()"><i class="fas fa-eraser mr-1"></i> Limpiar</button>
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

    <script>
        function parametros() {
            var numfactura = document.getElementById('numfactura').value.trim();
            if (numfactura === '') {
                toastr.error('Número de factura es requerido');
                return null;
            }
            return "/" + encodeURIComponent(numfactura)
                + "/" + $('#select-distrito').val()
                + "/" + $('#select-fondos').val()
                + "/" + $('#select-anio').val()
                + "/" + $('#select-lugarllenado').val();
        }

        function reportePdf() {
            var p = parametros();
            if (p) { window.open("{{ URL::to('admin/reportev2/pdf/factura') }}" + p); }
        }

        function reporteExcel() {
            var p = parametros();
            if (p) { window.location.href = "{{ URL::to('admin/reportev2/excel/factura') }}" + p; }
        }
    </script>
@stop
