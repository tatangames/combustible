@extends('backend.layouts.app')

@section('title', 'Detalle de contrato')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Contrato {{ $contrato->proceso_ref }}</h1>
            <p class="text-muted mb-0">Galonaje y monto asignados por distrito y combustible, y los aumentos del contrato.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <a href="{{ route('admin.contratos.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left mr-1"></i> Contratos
            </a>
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
                        <dl class="row ficha-admin mb-0">
                            <div class="col-md-4">
                                <dt>Proveedor</dt>
                                <dd>{{ $contrato->proveedor }}</dd>
                            </div>
                            <div class="col-md-4">
                                <dt>Vigencia</dt>
                                <dd>{{ $contrato->fechaDesdeFormat }} al {{ $contrato->fechaHastaFormat }}</dd>
                            </div>
                            <div class="col-md-4">
                                <dt>Orden de compra</dt>
                                <dd>{{ $contrato->orden_compra ?: '—' }}</dd>
                            </div>
                            <div class="col-12">
                                <dt>Nombre del proceso</dt>
                                <dd class="mb-0">{{ $contrato->nombre_proceso }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="card tarjeta-admin">
                    <div class="card-header d-flex flex-wrap align-items-center">
                        <h3 class="card-title mb-0">Distritos y combustibles</h3>
                        <div class="ml-auto encabezado-admin">
                            <button type="button" onclick="modalAgregar()" class="btn btn-primary">
                                <i class="fas fa-plus mr-1"></i> Agregar línea
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        <div id="tablaDatatable"></div>
                    </div>
                </div>

                <div class="card tarjeta-admin">
                    <div class="card-header d-flex flex-wrap align-items-center">
                        <h3 class="card-title mb-0">Aumentos del contrato</h3>
                        <span class="badge badge-pill badge-warning ml-2" id="total-aumentos"></span>
                        <div class="ml-auto encabezado-admin">
                            <button type="button" onclick="modalAumento()" class="btn btn-warning">
                                <i class="fas fa-arrow-up mr-1"></i> Registrar aumento
                            </button>
                        </div>
                    </div>
                    <div class="card-body" id="contenedor-aumentos"></div>
                </div>

            </div>
        </section>

        <!-- Línea: un solo modal para nuevo y editar -->
        <div class="modal fade" id="modalLinea">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title" id="titulo-linea"></h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-linea" onsubmit="event.preventDefault(); guardarLinea();">
                            <input type="hidden" id="id-linea"/>
                            <div class="row">
                                <div class="col-12 form-group">
                                    <label for="select-distrito">Distrito <span class="text-danger">*</span></label>
                                    <select class="form-control" id="select-distrito">
                                        @foreach($arrayDistritos as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="select-combustible">Combustible <span class="text-danger">*</span></label>
                                    <select class="form-control" id="select-combustible">
                                        @foreach($arrayCombustible as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="select-unidad">Unidad de medida <span class="text-danger">*</span></label>
                                    <select class="form-control" id="select-unidad">
                                        @foreach($arrayUnidad as $dato)
                                            <option value="{{ $dato->id }}">{{ $dato->nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 form-group">
                                    <label for="codigo">Código presupuestario <span class="text-danger">*</span></label>
                                    <input type="text" id="codigo" autocomplete="off" class="form-control" maxlength="50" />
                                </div>
                                <div class="col-md-6 form-group mb-md-0">
                                    <label for="cantidad">Cantidad <span class="text-danger">*</span></label>
                                    <input type="number" id="cantidad" step="0.0001" min="0" autocomplete="off" class="form-control" />
                                </div>
                                <div class="col-md-6 form-group mb-0">
                                    <label for="monto">Monto ($) <span class="text-danger">*</span></label>
                                    <input type="number" id="monto" step="0.01" min="0" autocomplete="off" class="form-control" />
                                </div>
                                <div class="col-12">
                                    <small class="form-text text-muted d-none" id="aviso-aumentos">
                                        <i class="fas fa-info-circle mr-1"></i>Esta línea tiene aumentos: aquí se edita lo contratado originalmente y los aumentos se vuelven a sumar.
                                    </small>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="guardarLinea()">
                            <i class="fas fa-save mr-1"></i> Guardar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Aumento -->
        <div class="modal fade" id="modalAumento">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-arrow-up mr-2 text-warning"></i>Registrar aumento</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-aumento" onsubmit="event.preventDefault(); guardarAumento();">
                            <div class="row">
                                <div class="col-12 form-group">
                                    <label for="aumento-linea">Línea del contrato <span class="text-danger">*</span></label>
                                    <select class="form-control" id="aumento-linea"></select>
                                </div>
                                <div class="col-12 form-group">
                                    <label for="aumento-fecha">Fecha <span class="text-danger">*</span></label>
                                    <input type="date" id="aumento-fecha" class="form-control" />
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="aumento-cantidad">Galones a aumentar</label>
                                    <input type="number" id="aumento-cantidad" step="0.0001" min="0" class="form-control" placeholder="0.00" />
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="aumento-monto">Monto a aumentar ($)</label>
                                    <input type="number" id="aumento-monto" step="0.01" min="0" class="form-control" placeholder="0.00" />
                                </div>
                                <div class="col-12 form-group mb-0">
                                    <label for="aumento-descripcion">Descripción <span class="text-muted font-weight-normal">(opcional)</span></label>
                                    <input type="text" id="aumento-descripcion" maxlength="300" autocomplete="off" class="form-control" placeholder="Ejemplo: Modificativa No. 1" />
                                    <small class="form-text text-muted">Los galones y el monto se suman a la línea elegida. Debe ingresar al menos uno de los dos.</small>
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-warning" onclick="guardarAumento()">
                            <i class="fas fa-save mr-1"></i> Registrar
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
        const idContrato = {{ $id }};
        const rutaTabla = "{{ url('/admin/contratos/detalle/tabla') }}/" + idContrato;

        // Carga las líneas (con DataTable) y la tarjeta de aumentos con una sola petición
        function cargarTabla() {
            $('#tablaDatatable').load(rutaTabla, function () {
                $('#tabla').DataTable({
                    paging: false,
                    searching: false,
                    info: false,
                    ordering: true,
                    order: [[0, 'asc']],
                    autoWidth: false,
                    responsive: true,
                    columnDefs: [{ targets: 5, orderable: false }],
                    language: { sEmptyTable: "Todavía no hay líneas. Use «Agregar línea»." },
                    dom: "<'table-responsive'tr>"
                });

                var aumentos = document.getElementById('plantilla-aumentos');
                $('#contenedor-aumentos').html(aumentos ? aumentos.innerHTML : '');
                var filas = $('#contenedor-aumentos tbody tr').length;
                $('#total-aumentos').text(filas > 0 ? filas : '');

                var lineas = document.getElementById('plantilla-lineas');
                $('#aumento-linea').html(lineas ? lineas.innerHTML : '');
            });
        }

        $(document).ready(cargarTabla);

        function recargar(){
            cargarTabla();
        }

        function modalAgregar(){
            document.getElementById('formulario-linea').reset();
            $('#id-linea').val('');
            $('#codigo').val('54110');
            $('#aviso-aumentos').addClass('d-none');
            $('#titulo-linea').html('<i class="fas fa-plus mr-2 text-primary"></i>Agregar línea');
            $('#modalLinea').modal('show');
        }

        function infoEditar(id){
            openLoading();
            document.getElementById('formulario-linea').reset();

            axios.post(url + '/contratos/detalle/informacion', { 'id': id })
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        var info = response.data.info;
                        $('#id-linea').val(id);
                        $('#select-distrito').val(info.id_distrito);
                        $('#select-combustible').val(info.id_combustible);
                        $('#select-unidad').val(info.id_unidad);
                        $('#codigo').val(info.codigo);
                        $('#cantidad').val(info.cantidad_original);
                        $('#monto').val(info.monto_original > 0 ? info.monto_original : '');
                        var conAumentos = parseFloat(info.cantidad) !== parseFloat(info.cantidad_original)
                            || parseFloat(info.monto) !== parseFloat(info.monto_original);
                        $('#aviso-aumentos').toggleClass('d-none', !conAumentos);
                        $('#titulo-linea').html('<i class="fas fa-pencil-alt mr-2 text-primary"></i>Editar línea');
                        $('#modalLinea').modal('show');
                    } else {
                        toastr.error('Información no encontrada');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Información no encontrada');
                });
        }

        function guardarLinea(){
            var id = $('#id-linea').val();
            var codigo = $('#codigo').val().trim();
            var cantidad = $('#cantidad').val();
            var monto = $('#monto').val();

            if (codigo === '') { toastr.error('El código presupuestario es requerido'); return; }
            if (cantidad === '' || parseFloat(cantidad) <= 0) { toastr.error('La cantidad debe ser mayor que cero'); return; }
            if (monto === '' || parseFloat(monto) <= 0) { toastr.error('El monto es requerido y debe ser mayor que cero'); return; }

            var formData = new FormData();
            formData.append('id', id === '' ? idContrato : id);
            formData.append('distrito', $('#select-distrito').val());
            formData.append('combustible', $('#select-combustible').val());
            formData.append('unidad', $('#select-unidad').val());
            formData.append('codigo', codigo);
            formData.append('cantidad', cantidad);
            formData.append('monto', monto);

            openLoading();
            axios.post(url + (id === '' ? '/contratos/detalle/nuevo' : '/contratos/detalle/editar'), formData)
                .then((response) => {
                    closeLoading();
                    var r = response.data.success;
                    // nuevo: 1 = repetido, 2 = guardado | editar: 1 = guardado, 3 = repetido
                    if ((id === '' && r === 2) || (id !== '' && r === 1)) {
                        toastr.success(id === '' ? 'Línea agregada' : 'Línea actualizada');
                        $('#modalLinea').modal('hide');
                        recargar();
                    } else if ((id === '' && r === 1) || (id !== '' && r === 3)) {
                        toastr.warning('Ese distrito ya tiene ese combustible en este contrato');
                    } else {
                        toastr.error('Revise los datos de la línea');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('No se pudo guardar');
                });
        }

        function infoBorrar(id, nombre){
            Swal.fire({
                title: '¿Eliminar la línea "' + $('<div>').text(nombre).html() + '"?',
                html: 'Se quitará este distrito y combustible del contrato.',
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
                    return axios.post(url + '/contratos/detalle/borrar', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Línea eliminada');
                } else if (r.value.success === 3) {
                    toastr.warning('No se puede eliminar: la línea tiene aumentos. Elimine primero los aumentos.');
                } else {
                    toastr.error('Error al eliminar');
                }
                recargar();
            });
        }

        function modalAumento(){
            if ($('#aumento-linea option').length === 0) {
                toastr.warning('Primero agregue al menos una línea al contrato');
                return;
            }
            document.getElementById('formulario-aumento').reset();
            var hoy = new Date();
            hoy.setMinutes(hoy.getMinutes() - hoy.getTimezoneOffset());
            $('#aumento-fecha').val(hoy.toISOString().slice(0, 10));
            $('#modalAumento').modal('show');
        }

        function guardarAumento(){
            var fecha = $('#aumento-fecha').val();
            var cantidad = parseFloat($('#aumento-cantidad').val() || 0);
            var monto = parseFloat($('#aumento-monto').val() || 0);

            if (fecha === '') { toastr.error('La fecha es requerida'); return; }
            if (cantidad < 0 || monto < 0) { toastr.error('Los valores no pueden ser negativos'); return; }
            if (cantidad <= 0 && monto <= 0) { toastr.error('Ingrese los galones o el monto a aumentar'); return; }

            var formData = new FormData();
            formData.append('detalle', $('#aumento-linea').val());
            formData.append('fecha', fecha);
            formData.append('cantidad', cantidad);
            formData.append('monto', monto);
            formData.append('descripcion', $('#aumento-descripcion').val().trim());

            openLoading();
            axios.post(url + '/contratos/aumento/nuevo', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Aumento registrado');
                        $('#modalAumento').modal('hide');
                        recargar();
                    } else {
                        toastr.error('Revise los datos del aumento');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('No se pudo registrar');
                });
        }

        function borrarAumento(id){
            Swal.fire({
                title: '¿Eliminar este aumento?',
                html: 'Sus galones y monto se restarán de la línea del contrato.',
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
                    return axios.post(url + '/contratos/aumento/borrar', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Aumento eliminado');
                } else {
                    toastr.error('Error al eliminar');
                }
                recargar();
            });
        }
    </script>
@stop
