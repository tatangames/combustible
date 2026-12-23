@extends('backend.layouts.app')

@section('title', 'Listado de facturas')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Listado de facturas</h1>
            <p class="text-muted mb-0">Busque, filtre y exporte las facturas de combustible.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="exportar('pdf')" class="btn btn-outline-danger">
                <i class="fas fa-file-pdf mr-1"></i> PDF
            </button>
            <button type="button" onclick="exportar('excel')" class="btn btn-outline-success ml-1">
                <i class="fas fa-file-excel mr-1"></i> Excel
            </button>
            <a href="{{ route('admin.facturav2.index') }}" class="btn btn-primary ml-1">
                <i class="fas fa-plus mr-1"></i> Nueva factura
            </a>
        </div>
    </div>
@stop

@section('css')
    <link href="{{ asset('css/dataTables.bootstrap4.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/responsive.bootstrap4.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/select2.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/select2-bootstrap-5-theme.min.css') }}" type="text/css" rel="stylesheet">
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <style>
        .filtros-admin label { font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: .25rem; }
        .filtros-admin .form-control, .filtros-admin .select2-selection { font-size: .875rem; }
        .rapidos .btn { font-size: .75rem; padding: .15rem .55rem; }
        #tabla-facturas_wrapper { position: relative; }
        div.dataTables_processing {
            position: absolute; top: 0; left: 0; right: 0; bottom: 0; margin: 0; width: auto; height: auto;
            background: rgba(255, 255, 255, .75); border: 0; box-shadow: none; z-index: 5;
            display: flex; align-items: center; justify-content: center;
        }
        .cargando-facturas { background: #fff; border: 1px solid #e5e7eb; border-radius: .5rem; padding: .7rem 1.2rem; box-shadow: 0 4px 12px rgba(0,0,0,.08); font-weight: 500; color: #374151; }
        .modal .seccion-form { font-size: .75rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; margin: 0 0 .6rem; }
    </style>
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">

                <!-- Filtros -->
                <div class="card tarjeta-admin">
                    <div class="card-body filtros-admin">
                        <form id="formulario-filtros" onsubmit="event.preventDefault(); filtrarDatos();">
                            <div class="row">
                                <div class="col-md-6 col-lg-3 form-group">
                                    <label for="fecha-desde">Fecha desde</label>
                                    <input type="date" class="form-control" id="fecha-desde">
                                </div>
                                <div class="col-md-6 col-lg-3 form-group">
                                    <label for="fecha-hasta">Fecha hasta</label>
                                    <input type="date" class="form-control" id="fecha-hasta">
                                </div>
                                <div class="col-md-6 col-lg-3 form-group">
                                    <label for="select-equipo">Equipo</label>
                                    <select class="form-control" id="select-equipo">
                                        <option value="0" selected>Todos</option>
                                        @foreach($arrayEquipos as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}{{ $dato->placa ? ' — ' . $dato->placa : '' }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3 form-group">
                                    <label for="select-producto">Producto</label>
                                    <select class="form-control" id="select-producto">
                                        <option value="0">Todos</option>
                                        @foreach($arrayCombus as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3 form-group mb-lg-0">
                                    <label for="select-distrito">Distrito</label>
                                    <select class="form-control" id="select-distrito">
                                        <option value="0">Todos</option>
                                        @foreach($arrayDistritos as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3 form-group mb-lg-0">
                                    <label for="select-fondos">Tipo de fondos</label>
                                    <select class="form-control" id="select-fondos">
                                        <option value="0">Todos</option>
                                        @foreach($arrayFondos as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3 form-group mb-lg-0">
                                    <label for="select-lugar">Lugar de llenado</label>
                                    <select class="form-control" id="select-lugar">
                                        <option value="0">Todos</option>
                                        @foreach($arrayLlenado as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3 form-group mb-0 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary flex-fill">
                                        <i class="fas fa-filter mr-1"></i> Filtrar
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary ml-2" onclick="limpiarFiltros()" title="Quitar todos los filtros">
                                        <i class="fas fa-eraser mr-1"></i> Limpiar
                                    </button>
                                </div>
                            </div>
                            <div class="rapidos mt-3">
                                <span class="text-muted small mr-1">Rápido:</span>
                                <button type="button" class="btn btn-light border" onclick="rangoRapido('hoy')">Hoy</button>
                                <button type="button" class="btn btn-light border" onclick="rangoRapido('mes')">Este mes</button>
                                <button type="button" class="btn btn-light border" onclick="rangoRapido('mesAnterior')">Mes anterior</button>
                                <button type="button" class="btn btn-light border" onclick="rangoRapido('anio')">Este año</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Tabla -->
                <div class="card tarjeta-admin">
                    <div class="card-header d-flex align-items-center">
                        <h3 class="card-title mb-0">Facturas</h3>
                        <span class="text-muted small ml-2" id="texto-filtros"></span>
                    </div>
                    <div class="card-body">
                        <table id="tabla-facturas" class="table table-bordered table-striped tabla-admin mb-0 w-100">
                            <thead>
                            <tr>
                                <th style="width: 95px">Fecha</th>
                                <th style="width: 95px"># Factura</th>
                                <th>Equipo</th>
                                <th style="width: 90px">Producto</th>
                                <th>Distrito / Fondos</th>
                                <th style="width: 100px">Galones</th>
                                <th style="width: 85px">Precio</th>
                                <th style="width: 105px">Total</th>
                                <th style="width: 110px">Lugar</th>
                                <th style="width: 150px">Opciones</th>
                            </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Editar factura -->
        <div class="modal fade" id="modalEditar">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-pencil-alt mr-2 text-primary"></i>Editar factura</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-editar" onsubmit="event.preventDefault(); editarRegistro();">
                            <input type="hidden" id="id-editar"/>
                            <p class="seccion-form"><i class="fas fa-file-invoice mr-1"></i> Datos de la factura</p>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="numfactura-editar"># de factura <span class="text-danger">*</span></label>
                                    <input type="text" id="numfactura-editar" maxlength="50" class="form-control">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="fecha-editar">Fecha <span class="text-danger">*</span></label>
                                    <input type="date" id="fecha-editar" class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="distrito-editar">Distrito</label>
                                    <select class="form-control" id="distrito-editar"></select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="fondo-editar">Tipo de fondos</label>
                                    <select class="form-control" id="fondo-editar"></select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="lugarllenado-editar">Lugar de llenado</label>
                                    <select class="form-control" id="lugarllenado-editar"></select>
                                </div>
                            </div>
                            <hr class="mt-0">
                            <p class="seccion-form"><i class="fas fa-gas-pump mr-1"></i> Consumo</p>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="equipo-editar">Equipo</label>
                                    <select class="form-control" id="equipo-editar"></select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="producto-editar">Producto</label>
                                    <select class="form-control" id="producto-editar"></select>
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="galones-editar"># Galones <span class="text-danger">*</span> <span class="text-muted font-weight-normal small">(máx. 3 decimales)</span></label>
                                    <input type="number" id="galones-editar" step="0.001" min="0" class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="precio-editar">Precio unitario ($) <span class="text-danger">*</span> <span class="text-muted font-weight-normal small">(máx. 2 decimales)</span></label>
                                    <input type="number" id="precio-editar" step="0.01" min="0" class="form-control">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label for="km-editar">KM <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="text" id="km-editar" maxlength="15" class="form-control">
                                </div>
                                <div class="col-12 form-group mb-0">
                                    <label for="descripcion-editar">Descripción <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="text" id="descripcion-editar" maxlength="800" class="form-control">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="editarRegistro()">
                            <i class="fas fa-save mr-1"></i> Actualizar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('js')
    <script src="{{ asset('js/jquery.dataTables.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/dataTables.bootstrap4.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/dataTables.responsive.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/responsive.bootstrap4.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>
    <script src="{{ asset('js/select2.min.js') }}" type="text/javascript"></script>

    <script>
        const rutaDatos = "{{ url('/admin/facturav2/listado/datos') }}";
        const rutaPdf = "{{ url('/admin/facturav2/listado/pdf') }}";
        const rutaExcel = "{{ url('/admin/facturav2/listado/excel') }}";
        let tabla = null;

        const fmtNum = (n, d) => Number(n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d });
        const escapar = t => $('<div>').text(t == null ? '' : t).html();

        // Filtros actuales del formulario (también se usan para exportar)
        function filtros() {
            return {
                desde: $('#fecha-desde').val(),
                hasta: $('#fecha-hasta').val(),
                equipo: $('#select-equipo').val(),
                producto: $('#select-producto').val(),
                distrito: $('#select-distrito').val(),
                fondos: $('#select-fondos').val(),
                lugar: $('#select-lugar').val()
            };
        }

        $(document).ready(function () {
            $('#select-equipo').select2({
                theme: "bootstrap-5",
                language: { noResults: function () { return "Búsqueda no encontrada"; } }
            });

            // Equipo del modal de editar con buscador (dentro del modal para que el buscador reciba el foco)
            $('#equipo-editar').select2({
                theme: "bootstrap-5",
                dropdownParent: $('#modalEditar'),
                language: { noResults: function () { return "Búsqueda no encontrada"; } }
            });

            tabla = $('#tabla-facturas').DataTable({
                serverSide: true,
                processing: true,
                searchDelay: 450,
                paging: true,
                lengthChange: true,
                ordering: true,
                order: [[0, 'desc']],
                autoWidth: false,
                responsive: true,
                pageLength: 25,
                pagingType: "full_numbers",
                lengthMenu: [[10, 25, 50, 100, 250], [10, 25, 50, 100, 250]],
                ajax: {
                    url: rutaDatos,
                    data: function (d) { return $.extend(d, filtros()); },
                    dataSrc: 'data',
                    error: function () { toastr.error('No se pudieron cargar las facturas'); }
                },
                columns: [
                    { data: 'fechaFormat', className: 'text-nowrap' },
                    { data: 'numero_factura', render: d => '<span class="celda-nombre">' + escapar(d) + '</span>' },
                    { data: 'equipo', render: (d, t, f) => escapar(d) + (f.placa ? '<div class="texto-secundario">' + escapar(f.placa) + '</div>' : '') },
                    { data: 'producto', render: d => escapar(d) },
                    { data: 'distrito', render: (d, t, f) => escapar(d || '—') + '<div class="texto-secundario">' + escapar(f.fondos || '') + '</div>' },
                    { data: 'cantidad', className: 'text-right text-nowrap', render: d => fmtNum(d, 3) },
                    { data: 'unitario', className: 'text-right text-nowrap', render: d => '$' + fmtNum(d, 2) },
                    { data: 'total', className: 'text-right text-nowrap font-weight-bold', render: d => '$' + fmtNum(d, 2) },
                    { data: 'lugar', render: d => escapar(d || '—') },
                    { data: 'id', orderable: false, searchable: false, className: 'text-nowrap', render: function (id, t, f) {
                        return '<button type="button" class="btn btn-primary btn-tabla" onclick="informacion(' + id + ')" title="Editar la factura">' +
                            '<i class="fas fa-pencil-alt mr-1"></i> Editar</button> ' +
                            '<button type="button" class="btn btn-danger btn-tabla" onclick="modalBorrar(' + id + ')" title="Eliminar la factura">' +
                            '<i class="fas fa-trash-alt mr-1"></i> Eliminar</button>';
                    } }
                ],
                language: {
                    sProcessing: '<div class="cargando-facturas"><i class="fas fa-spinner fa-spin mr-2 text-primary"></i>Cargando facturas...</div>',
                    sLengthMenu: "Mostrar _MENU_ registros",
                    sZeroRecords: "No se encontraron facturas con estos filtros",
                    sEmptyTable: "No hay facturas",
                    sInfo: "Mostrando _START_ a _END_ de _TOTAL_ facturas",
                    sInfoEmpty: "Mostrando 0 a 0 de 0 facturas",
                    sInfoFiltered: "",
                    sSearch: "Buscar:",
                    oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" }
                },
                dom:
                    "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                    "<'table-responsive'tr>" +
                    "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
            });

            $('#tabla-facturas_length select').addClass('form-control form-control-sm');
            $('#tabla-facturas_filter input').addClass('form-control form-control-sm').attr('placeholder', '# factura, equipo, placa, KM');
            actualizarTextoFiltros();
        });

        function actualizarTextoFiltros() {
            var f = filtros(), partes = [];
            if (f.desde || f.hasta) partes.push((f.desde ? f.desde.split('-').reverse().join('-') : 'inicio') + ' al ' + (f.hasta ? f.hasta.split('-').reverse().join('-') : 'hoy'));
            ['equipo', 'producto', 'distrito', 'fondos', 'lugar'].forEach(function (k) {
                var sel = $('#select-' + k);
                if (sel.val() && sel.val() !== '0') partes.push(sel.find('option:selected').text().trim());
            });
            $('#texto-filtros').text(partes.length ? '· ' + partes.join(' · ') : '· todas');
        }

        function filtrarDatos() {
            var f = filtros();
            if (f.desde && f.hasta && f.hasta < f.desde) {
                toastr.error('La fecha hasta no puede ser menor que la fecha desde');
                return;
            }
            actualizarTextoFiltros();
            tabla.ajax.reload();
        }

        function limpiarFiltros() {
            $('#fecha-desde, #fecha-hasta').val('');
            $('#select-equipo').val('0').trigger('change');
            $('#select-producto, #select-distrito, #select-fondos, #select-lugar').val('0');
            tabla.search('');
            filtrarDatos();
        }

        function rangoRapido(tipo) {
            var hoy = new Date(), desde, hasta;
            var iso = d => { var x = new Date(d); x.setMinutes(x.getMinutes() - x.getTimezoneOffset()); return x.toISOString().slice(0, 10); };
            if (tipo === 'hoy') { desde = hasta = hoy; }
            else if (tipo === 'mes') { desde = new Date(hoy.getFullYear(), hoy.getMonth(), 1); hasta = hoy; }
            else if (tipo === 'mesAnterior') { desde = new Date(hoy.getFullYear(), hoy.getMonth() - 1, 1); hasta = new Date(hoy.getFullYear(), hoy.getMonth(), 0); }
            else { desde = new Date(hoy.getFullYear(), 0, 1); hasta = hoy; }
            $('#fecha-desde').val(iso(desde));
            $('#fecha-hasta').val(iso(hasta));
            filtrarDatos();
        }

        function recargar() {
            tabla.ajax.reload(null, false);
        }

        // Exporta con los mismos filtros y la búsqueda actual
        function exportar(tipo) {
            var f = filtros();
            f.buscar = tabla.search();
            var params = $.param(Object.fromEntries(Object.entries(f).filter(([k, v]) => v && v !== '0')));
            var destino = (tipo === 'pdf' ? rutaPdf : rutaExcel) + (params ? '?' + params : '');

            if (tipo === 'pdf') {
                window.open(destino, '_blank');
            } else {
                toastr.info('Generando Excel, la descarga empezará en unos segundos...');
                window.location.href = destino;
            }
        }

        function modalBorrar(id) {
            var fila = tabla.rows().data().toArray().find(r => r.id === id) || {};
            Swal.fire({
                title: '¿Eliminar la factura #' + escapar(fila.numero_factura || '') + '?',
                html: (fila.fechaFormat ? escapar(fila.fechaFormat) + ' · ' + escapar(fila.equipo) + ' · ' + escapar(fila.producto) + ' · ' +
                    fmtNum(fila.cantidad, 3) + ' gal · $' + fmtNum(fila.total, 2) + '<br>' : '') + 'Esta acción no se puede deshacer.',
                type: 'warning',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#dc3545',
                reverseButtons: true,
                focusCancel: true,
                showLoaderOnConfirm: true,
                allowOutsideClick: function () { return !Swal.isLoading(); },
                preConfirm: function () {
                    return axios.post(url + '/facturav2/borrar', { 'id': id })
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Factura eliminada');
                    recargar();
                } else {
                    toastr.error('Error al eliminar');
                }
            });
        }

        function informacion(id){
            openLoading();
            document.getElementById("formulario-editar").reset();

            axios.post(url+'/facturav2/informacion', {
                'id': id
            })
                .then((response) => {
                    closeLoading();
                    if(response.data.success === 1){
                        $('#modalEditar').modal('show');
                        $('#id-editar').val(id);

                        $('#numfactura-editar').val(response.data.info.numero_factura);
                        $('#fecha-editar').val(response.data.info.fecha);
                        $('#galones-editar').val(response.data.info.cantidad);
                        $('#precio-editar').val(response.data.info.unitario);
                        $('#km-editar').val(response.data.info.km);
                        $('#descripcion-editar').val(response.data.info.descripcion);

                        document.getElementById("producto-editar").options.length = 0;
                        document.getElementById("equipo-editar").options.length = 0;
                        document.getElementById("fondo-editar").options.length = 0;
                        document.getElementById("distrito-editar").options.length = 0;
                        document.getElementById("lugarllenado-editar").options.length = 0;

                        $.each(response.data.arrayproducto, function( key, val ){
                            if(response.data.info.id_tipocombustible == val.id){
                                $('#producto-editar').append('<option value="' +val.id +'" selected="selected">'+ val.nombre +'</option>');
                            }else{
                                $('#producto-editar').append('<option value="' +val.id +'">'+ val.nombre +'</option>');
                            }
                        });

                        $.each(response.data.arrayequipo, function( key, val ){
                            var texto = val.nombre + (val.placa ? ' — ' + val.placa : '');
                            $('#equipo-editar').append(new Option(texto, val.id, false, response.data.info.id_equipo == val.id));
                        });
                        $('#equipo-editar').trigger('change');

                        if(response.data.info.producto == 'D'){
                            document.getElementById('producto-editar').options.selectedIndex = 0;
                        }

                        // Lugar de Llenado — opción vacía (null) primero
                        $('#lugarllenado-editar').append('<option value="">-- Sin lugar de llenado --</option>');
                        $.each(response.data.arraylugarllenado, function( key, val ){
                            if(response.data.info.id_lugarllenado == val.id){
                                $('#lugarllenado-editar').append('<option value="' + val.id + '" selected="selected">' + val.nombre + '</option>');
                            } else {
                                $('#lugarllenado-editar').append('<option value="' + val.id + '">' + val.nombre + '</option>');
                            }
                        });

                        // Si no tiene lugar asignado, selecciona la opción vacía (null)
                        if(!response.data.info.id_lugarllenado){
                            $('#lugarllenado-editar').val('');
                        }

                        $.each(response.data.arrayfondos, function( key, val ){
                            if(response.data.info.id_fondos == val.id){
                                $('#fondo-editar').append('<option value="' +val.id +'" selected="selected">'+ val.nombre +'</option>');
                            }else{
                                $('#fondo-editar').append('<option value="' +val.id +'">'+ val.nombre +'</option>');
                            }
                        });

                        $.each(response.data.arraydistrito, function( key, val ){
                            if(response.data.info.id_distrito == val.id){
                                $('#distrito-editar').append('<option value="' +val.id +'" selected="selected">'+ val.nombre +'</option>');
                            }else{
                                $('#distrito-editar').append('<option value="' +val.id +'">'+ val.nombre +'</option>');
                            }
                        });

                    }else{
                        toastr.error('Información no encontrada');
                    }

                })
                .catch((error) => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }


        function editarRegistro(){
            var id = document.getElementById('id-editar').value;
            var numfactura = document.getElementById('numfactura-editar').value;
            var equipo = document.getElementById('equipo-editar').value;
            var producto = document.getElementById('producto-editar').value;
            var fecha = document.getElementById('fecha-editar').value;
            var galones = document.getElementById('galones-editar').value;
            var unitario = document.getElementById('precio-editar').value;
            var km = document.getElementById('km-editar').value;
            var descripcion = document.getElementById('descripcion-editar').value;

            var fondos = document.getElementById('fondo-editar').value;
            var distrito = document.getElementById('distrito-editar').value;
            var lugarllenado = document.getElementById('lugarllenado-editar').value;


            if(numfactura === ''){
                toastr.error('# Factura es requerido');
                return
            }

            if(fecha === ''){
                toastr.error('Fecha es requerido');
                return
            }

            if(galones === ''){
                toastr.error('# de Galones es requerido');
                return
            }

            if(unitario === ''){
                toastr.error('Precio Unitario es requerido');
                return
            }

            if (!/^\d+(\.\d{1,3})?$/.test(galones)) { toastr.error('# Galones admite máximo 3 decimales'); return; }
            if (!/^\d+(\.\d{1,2})?$/.test(unitario)) { toastr.error('Precio Unitario admite máximo 2 decimales'); return; }

            openLoading();
            var formData = new FormData();
            formData.append('id', id);
            formData.append('numfactura', numfactura);
            formData.append('fecha', fecha);
            formData.append('equipo', equipo);
            formData.append('producto', producto);
            formData.append('galones', galones);
            formData.append('unitario', unitario);
            formData.append('km', km);
            formData.append('descripcion', descripcion);
            formData.append('fondo', fondos);
            formData.append('distrito', distrito);
            formData.append('lugarllenado', lugarllenado);

            axios.post(url+'/facturav2/actualizar', formData, {
            })
                .then((response) => {
                    closeLoading();

                    if(response.data.success === 0) {
                        toastr.error('Faltan campos para Registrar');
                    }
                    else if(response.data.success === 1){
                        toastr.success('Actualizado');
                        $('#modalEditar').modal('hide');
                        recargar();
                    }
                    else {
                        toastr.error('error al registrar');
                    }
                })
                .catch((error) => {
                    toastr.error('error al registrar');
                    closeLoading();
                });
        }
    </script>
@stop
