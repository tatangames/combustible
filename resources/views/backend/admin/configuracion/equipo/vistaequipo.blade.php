@extends('backend.layouts.app')

@section('title', 'Equipos')

@section('content_header')
    <div class="d-flex flex-wrap align-items-center justify-content-between encabezado-admin">
        <div>
            <h1 class="m-0">Equipos</h1>
            <p class="text-muted mb-0">Vehículos y maquinaria a los que se les carga combustible. Solo se pueden eliminar los que no tienen facturas.</p>
        </div>
        <div class="mt-2 mt-md-0">
            <button type="button" onclick="modalAgregar()" class="btn btn-primary">
                <i class="fas fa-plus mr-1"></i> Nuevo equipo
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
                    <div class="card-header d-flex align-items-center">
                        <h3 class="card-title mb-0">Lista de equipos</h3>
                        <span class="badge badge-pill badge-primary ml-2" id="total-registros"></span>
                    </div>
                    <div class="card-body">
                        <div id="tablaDatatable"></div>
                    </div>
                </div>
            </div>
        </section>

        <div class="modal fade" id="modalAgregar">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-truck mr-2 text-primary"></i>Nuevo equipo</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-nuevo" onsubmit="event.preventDefault(); nuevoRegistro();">
                            <div class="form-group">
                                <label for="nombre-nuevo"># de Equipo</label>
                                <input type="text" id="nombre-nuevo" autocomplete="off" placeholder="Ejemplo: 104" class="form-control" maxlength="100" />
                            </div>
                            <div class="form-group mb-0">
                                <label for="placa-nuevo">Placa <span class="text-muted font-weight-normal">(opcional)</span></label>
                                <input type="text" id="placa-nuevo" autocomplete="off" placeholder="Ejemplo: N8464" class="form-control" maxlength="20" />
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer justify-content-between">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="nuevoRegistro()">
                            <i class="fas fa-save mr-1"></i> Guardar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="modalEditar">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h4 class="modal-title"><i class="fas fa-pencil-alt mr-2 text-primary"></i>Editar equipo</h4>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Cerrar">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <form id="formulario-editar" onsubmit="event.preventDefault(); editarRegistro();">
                            <input type="hidden" id="id-editar"/>
                            <div class="form-group">
                                <label for="nombre-editar"># de Equipo</label>
                                <input type="text" id="nombre-editar" autocomplete="off" class="form-control" maxlength="100" />
                            </div>
                            <div class="form-group mb-0">
                                <label for="placa-editar">Placa <span class="text-muted font-weight-normal">(opcional)</span></label>
                                <input type="text" id="placa-editar" autocomplete="off" class="form-control" maxlength="20" />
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
    <script src="{{ asset('js/sweetalert2.all.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        const rutaTabla = "{{ url('/admin/equipo/tabla') }}";

        // Carga la tabla y le aplica DataTable (también al recargar después de guardar o eliminar)
        function cargarTabla() {
            $('#tablaDatatable').load(rutaTabla, function () {
                var tabla = $('#tabla').DataTable({
                    paging: true,
                    lengthChange: true,
                    searching: true,
                    ordering: true,
                    order: [[0, 'asc']],
                    info: true,
                    autoWidth: false,
                    responsive: true,
                    pagingType: "full_numbers",
                    columnDefs: [{ targets: 3, searchable: false, orderable: false }],
                    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todo"]],
                    language: {
                        sProcessing: "Procesando...",
                        sLengthMenu: "Mostrar _MENU_ registros",
                        sZeroRecords: "No se encontraron equipos",
                        sEmptyTable: "Todavía no hay equipos",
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
                $('#tabla_filter input').addClass('form-control form-control-sm').attr('placeholder', 'Equipo o placa');
                $('#total-registros').text(tabla.rows().count());
            });
        }

        $(document).ready(cargarTabla);

        function recargar(){
            cargarTabla();
        }

        function modalAgregar(){
            document.getElementById("formulario-nuevo").reset();
            $('#modalAgregar').modal('show');
            setTimeout(function () { $('#nombre-nuevo').trigger('focus'); }, 400);
        }

        // Confirma antes de eliminar (el servidor vuelve a comprobar que no tenga facturas)
        function modalBorrar(id, nombre){
            Swal.fire({
                title: '¿Eliminar el equipo "' + $('<div>').text(nombre).html() + '"?',
                html: 'El equipo no tiene facturas. Esta acción no se puede deshacer.',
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
                    return axios.post(url + '/equipo/borrar', formData)
                        .then(function (response) { return response.data; })
                        .catch(function () { Swal.showValidationMessage('No se pudo eliminar. Intente de nuevo.'); });
                }
            }).then(function (r) {
                if (!r.value) return;
                if (r.value.success === 1) {
                    toastr.success('Equipo eliminado');
                } else if (r.value.success === 3) {
                    toastr.warning('No se puede eliminar: el equipo ya tiene facturas');
                } else {
                    toastr.error('Error al eliminar');
                }
                recargar();
            });
        }

        function nuevoRegistro(){

            var nombre = document.getElementById('nombre-nuevo').value;
            var placa = document.getElementById('placa-nuevo').value;

            if(nombre === ''){
                toastr.error('El número de equipo es requerido');
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('nombre', nombre);
            formData.append('placa', placa);

            axios.post(url+'/equipo/nuevo', formData, {
            })
                .then((response) => {
                    closeLoading();
                    if(response.data.success === 1){
                        toastr.success('Registrado');
                        $('#modalAgregar').modal('hide');
                        recargar();
                    }
                    else {
                        toastr.error('Error al registrar');
                    }
                })
                .catch((error) => {
                    toastr.error('Error al registrar');
                    closeLoading();
                });
        }

        function informacion(id){
            openLoading();
            document.getElementById("formulario-editar").reset();

            axios.post(url+'/equipo/informacion',{
                'id': id
            })
                .then((response) => {
                    closeLoading();
                    if(response.data.success === 1){
                        $('#modalEditar').modal('show');
                        $('#id-editar').val(id);

                        $('#nombre-editar').val(response.data.info.nombre);
                        $('#placa-editar').val(response.data.info.placa);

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
            var nombre = document.getElementById('nombre-editar').value;
            var placa = document.getElementById('placa-editar').value;

            if(nombre === ''){
                toastr.error('El número de equipo es requerido');
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('id', id);
            formData.append('nombre', nombre);
            formData.append('placa', placa);

            axios.post(url+'/equipo/editar', formData, {
            })
                .then((response) => {
                    closeLoading();

                    if(response.data.success === 1){
                        toastr.success('Actualizado');
                        $('#modalEditar').modal('hide');
                        recargar();
                    }
                    else {
                        toastr.error('Error al actualizar');
                    }
                })
                .catch((error) => {
                    toastr.error('Error al actualizar');
                    closeLoading();
                });
        }



    </script>
@stop
