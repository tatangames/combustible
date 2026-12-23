@extends('backend.layouts.app')

@section('title', 'Contratos')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Contratos</h1>
            <p class="text-muted mb-0">Contratos de combustible. En el detalle se asigna el galonaje y monto por distrito y se registran los aumentos.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="modalAgregar()" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Nuevo contrato
            </button>
        </div>
    </div>
@stop

@section('css')
    <link href="{{ asset('css/dataTables.bootstrap4.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/responsive.bootstrap4.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
@stop

@section('content')
    <div id="divcontenedor">
        <section class="content">
            <div class="container-fluid">
                <div class="card tarjeta-admin">
                    <div class="card-body">
                        <div class="row align-items-center">
                            <div class="col-lg-5 mb-2 mb-lg-0">
                                <label for="select-vigente" class="mb-1"><i class="fas fa-check-circle text-primary mr-1"></i>Contrato vigente para nuevas facturas</label>
                                <select id="select-vigente" class="form-control" onchange="cambiarVigente()">
                                    <option value="0">Ninguno (sin verificación)</option>
                                    @foreach($arrayContratos as $c)
                                        <option value="{{ $c->id }}" @if($c->vigente) selected @endif>
                                            {{ $c->proceso_ref }} — {{ date('d-m-Y', strtotime($c->fecha_desde)) }} al {{ date('d-m-Y', strtotime($c->fecha_hasta)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-lg-7">
                                <small class="text-muted d-block">
                                    Al registrar una <b>Nueva Factura</b> se verifica contra este contrato si todavía alcanzan los
                                    <b>galones</b> y el <b>monto</b> del combustible elegido, y se muestra cuánto queda.
                                    Solo cuentan las facturas con fecha dentro de la vigencia del contrato.
                                </small>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card tarjeta-admin">
                    <div class="card-header d-flex align-items-center">
                        <h3 class="card-title mb-0">Lista de contratos</h3>
                        <span class="badge badge-pill badge-primary ml-2" id="total-registros"></span>
                    </div>
                    <div class="card-body">
                        <div id="tablaDatatable"></div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Un solo modal para nuevo y editar -->
        <div class="modal fade" id="modalContrato">
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="titulo-modal"></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-contrato" onsubmit="event.preventDefault(); guardarContrato();">
                            <input type="hidden" id="id-contrato"/>
                            <div class="row">
                                <div class="col-md-6 form-group">
                                    <label for="proceso-referencia">Proceso de referencia <span class="text-danger">*</span></label>
                                    <input type="text" id="proceso-referencia" autocomplete="off" class="form-control" maxlength="100" placeholder="Ejemplo: LCB-008-2026SAN" />
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="orden-compra">Orden de compra <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="text" id="orden-compra" autocomplete="off" class="form-control" maxlength="100" />
                                </div>
                                <div class="col-12 form-group">
                                    <label for="proveedor">Proveedor <span class="text-danger">*</span></label>
                                    <input type="text" id="proveedor" autocomplete="off" class="form-control" maxlength="100" />
                                </div>
                                <div class="col-12 form-group">
                                    <label for="nombre-proceso">Nombre del proceso <span class="text-danger">*</span></label>
                                    <textarea id="nombre-proceso" rows="2" class="form-control" maxlength="600"></textarea>
                                </div>
                                <div class="col-md-6 form-group mb-md-0">
                                    <label for="fecha-desde">Fecha desde <span class="text-danger">*</span></label>
                                    <input type="date" id="fecha-desde" class="form-control" />
                                </div>
                                <div class="col-md-6 form-group mb-0">
                                    <label for="fecha-hasta">Fecha hasta <span class="text-danger">*</span></label>
                                    <input type="date" id="fecha-hasta" class="form-control" />
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="guardarContrato()">
                            <i class="fas fa-save mr-1"></i> Guardar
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
    <script src="{{ asset('js/sweetalert2.all.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        const rutaTabla = "{{ url('/admin/contratos/tabla') }}";

        function cargarTabla() {
            $('#tablaDatatable').load(rutaTabla, function () {
                var tabla = $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[2, 'desc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: "full_numbers",
                    columnDefs: [{ targets: 5, searchable: false, orderable: false }],
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todo"]],
                    language: {
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron contratos",
                        sEmptyTable: "Todavía no hay contratos",
                        sInfo: "Mostrando _START_ a _END_ de _TOTAL_ registros",
                        sInfoEmpty: "Mostrando 0 a 0 de 0 registros",
                        sInfoFiltered: "(filtrado de _MAX_)",
                        sSearch: "Buscar:",
                        oPaginate: { sFirst: "Primero", sLast: "Último", sNext: "Siguiente", sPrevious: "Anterior" },
                        oAria: { sSortAscending: ": ordenar ascendente", sSortDescending: ": ordenar descendente" }
                    },
                    dom:
                        "<'row align-items-center mb-2'<'col-sm-12 col-md-6'l><'col-sm-12 col-md-6 text-md-right'f>>" +
                        "<'table-responsive'tr>" +
                        "<'row align-items-center'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>"
                });

                $('#tabla_length select').addClass('form-control form-control-sm');
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Proceso o proveedor');
                $('#total-registros').text(tabla.rows().count());
            });
        }

        $(document).ready(cargarTabla);

        function recargar(){
            cargarTabla();
        }

        function infoDetalle(id){
            window.location.href = "{{ url('/admin/contratos/detalle/index') }}/" + id;
        }

        function modalAgregar(){
            document.getElementById('formulario-contrato').reset();
            $('#id-contrato').val('');
            $('#titulo-modal').html('<i class="fas fa-file-contract mr-2 text-primary"></i>Nuevo contrato');
            $('#modalContrato').modal('show');
            setTimeout(function () { $('#proceso-referencia').trigger('focus'); }, 400);
        }

        function infoEditar(id){
            openLoading();
            document.getElementById('formulario-contrato').reset();

            axios.post(url + '/contratos/informacion', { 'id': id })
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        var info = response.data.info;
                        $('#id-contrato').val(id);
                        $('#proceso-referencia').val(info.proceso_ref);
                        $('#orden-compra').val(info.orden_compra);
                        $('#proveedor').val(info.proveedor);
                        $('#nombre-proceso').val(info.nombre_proceso);
                        $('#fecha-desde').val(info.fecha_desde);
                        $('#fecha-hasta').val(info.fecha_hasta);
                        $('#titulo-modal').html('<i class="fas fa-pencil-alt mr-2 text-primary"></i>Editar contrato');
                        $('#modalContrato').modal('show');
                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function guardarContrato(){
            var id = $('#id-contrato').val();
            var datos = {
                procesoReferencia: $('#proceso-referencia').val().trim(),
                ordenCompra: $('#orden-compra').val().trim(),
                proveedor: $('#proveedor').val().trim(),
                proceso: $('#nombre-proceso').val().trim(),
                fechaDesde: $('#fecha-desde').val(),
                fechaHasta: $('#fecha-hasta').val()
            };

            if (datos.procesoReferencia === '') { toastr.error('El proceso de referencia es requerido'); return; }
            if (datos.proveedor === '') { toastr.error('El proveedor es requerido'); return; }
            if (datos.proceso === '') { toastr.error('El nombre del proceso es requerido'); return; }
            if (datos.fechaDesde === '') { toastr.error('La fecha desde es requerida'); return; }
            if (datos.fechaHasta === '') { toastr.error('La fecha hasta es requerida'); return; }
            if (datos.fechaHasta < datos.fechaDesde) { toastr.error('La fecha hasta no puede ser menor que la fecha desde'); return; }

            var formData = new FormData();
            Object.keys(datos).forEach(function (k) { formData.append(k, datos[k]); });
            if (id !== '') formData.append('id', id);

            openLoading();
            axios.post(url + (id === '' ? '/contratos/nuevo' : '/contratos/editar'), formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        $('#modalContrato').modal('hide');
                        if (id === '') {
                            // Contrato nuevo: se pregunta si quiere ir a asignar el detalle
                            Swal.fire({
                                title: 'Contrato registrado',
                                text: '¿Desea agregar ahora los distritos y combustibles del contrato?',
                                type: 'success',
                                icon: 'success',
                                showCancelButton: true,
                                confirmButtonText: 'Ir al detalle',
                                cancelButtonText: 'Después'
                            }).then(function (r) {
                                if (r.value) infoDetalle(response.data.id);
                                else location.reload();
                            });
                        } else {
                            toastr.success('Contrato actualizado');
                            setTimeout(function () { location.reload(); }, 600);
                        }
                    } else {
                        toastr.error('Revise los datos del contrato');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('No se pudo guardar');
                });
        }

        function cambiarVigente(){
            var sel = document.getElementById('select-vigente');
            var formData = new FormData();
            formData.append('id', sel.value);

            openLoading();
            axios.post(url + '/contratos/vigente', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success(sel.value === '0' ? 'Sin contrato vigente: las facturas no se verificarán' : 'Contrato vigente actualizado');
                        recargar();
                    } else {
                        toastr.error('No se pudo cambiar el contrato vigente');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('No se pudo cambiar el contrato vigente');
                });
        }

        function modalBorrar(id, nombre){
            Swal.fire({
                title: '¿Eliminar el contrato "' + $('<div>').text(nombre).html() + '"?',
                html: 'El contrato no tiene distritos asignados. Esta acción no se puede deshacer.',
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
                    var formData = new FormData();
                    formData.append('id', id);
                    return axios.post(url + '/contratos/borrar', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Contrato eliminado');
                } else if (r.value.success === 3) {
                    toastr.warning('No se puede eliminar: el contrato ya tiene distritos asignados');
                } else if (r.value.success === 4) {
                    toastr.warning('No se puede eliminar: es el contrato vigente para facturas');
                } else {
                    toastr.error('Error al eliminar');
                }
                recargar();
            });
        }
    </script>
@stop
