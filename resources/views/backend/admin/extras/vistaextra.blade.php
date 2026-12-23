@extends('backend.layouts.app')

@section('title', 'Nombre a Reporte')

@section('css')
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/tablas-admin.css') }}?v={{ filemtime(public_path('css/tablas-admin.css')) }}" rel="stylesheet">
    <style>
        .firma-vista { border: 1px dashed #d1d5db; border-radius: .5rem; background: #fafafa; padding: 1.4rem .75rem .8rem; text-align: center; margin-top: .75rem; }
        .firma-vista .linea { border-top: 1px solid #111827; width: 80%; margin: 0 auto .35rem; }
        .firma-vista .nombre { font-weight: 600; font-size: .9rem; min-height: 1.3em; }
        .firma-vista .cargo { color: #6b7280; font-size: .82rem; min-height: 1.2em; }
        .firma-vista small { display: block; font-size: .68rem; color: #9ca3af; text-transform: uppercase; letter-spacing: .04em; margin-bottom: .9rem; }
    </style>
@stop

@section('content_header')
    <div class="encabezado-admin">
        <h1 class="m-0">Nombres en reportes</h1>
        <p class="text-muted mb-0">Firmas y gasolinera que aparecen en los reportes. Se copian a cada factura nueva al registrarla; las facturas ya registradas conservan los nombres que tenían.</p>
    </div>
@stop

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-xl-9">
                    <div class="card tarjeta-admin reporte-admin">
                        <form id="formulario-nombres" onsubmit="event.preventDefault(); actualizar();">
                            <div class="card-body filtros-admin">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p class="seccion-form"><i class="fas fa-signature mr-1"></i> Firma 1 (columna izquierda)</p>
                                        <div class="form-group">
                                            <label for="nombre1">Nombre</label>
                                            <input type="text" id="nombre1" autocomplete="off" class="form-control" maxlength="200" value="{{ $infoExtra->nombre1 }}" oninput="vistaPrevia()">
                                        </div>
                                        <div class="form-group mb-0">
                                            <label for="nombre2">Cargo</label>
                                            <input type="text" id="nombre2" autocomplete="off" class="form-control" maxlength="200" value="{{ $infoExtra->nombre2 }}" oninput="vistaPrevia()">
                                        </div>
                                        <div class="firma-vista">
                                            <small>Así se verá</small>
                                            <div class="linea"></div>
                                            <div class="nombre" id="vista-nombre1"></div>
                                            <div class="cargo" id="vista-nombre2"></div>
                                        </div>
                                    </div>
                                    <div class="col-md-6 mt-4 mt-md-0">
                                        <p class="seccion-form"><i class="fas fa-signature mr-1"></i> Firma 2 (columna derecha)</p>
                                        <div class="form-group">
                                            <label for="nombre3">Nombre</label>
                                            <input type="text" id="nombre3" autocomplete="off" class="form-control" maxlength="200" value="{{ $infoExtra->nombre3 }}" oninput="vistaPrevia()">
                                        </div>
                                        <div class="form-group mb-0">
                                            <label for="nombre4">Cargo</label>
                                            <input type="text" id="nombre4" autocomplete="off" class="form-control" maxlength="200" value="{{ $infoExtra->nombre4 }}" oninput="vistaPrevia()">
                                        </div>
                                        <div class="firma-vista">
                                            <small>Así se verá</small>
                                            <div class="linea"></div>
                                            <div class="nombre" id="vista-nombre3"></div>
                                            <div class="cargo" id="vista-nombre4"></div>
                                        </div>
                                    </div>
                                </div>

                                <hr class="my-4">

                                <p class="seccion-form"><i class="fas fa-gas-pump mr-1"></i> Gasolinera</p>
                                <div class="form-group mb-0" style="max-width: 520px">
                                    <label for="gasolinera">Nombre de la gasolinera <span class="text-danger">*</span></label>
                                    <input type="text" id="gasolinera" autocomplete="off" class="form-control" maxlength="200" value="{{ $infoExtra->nombre_gasolinera }}">
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Guardar cambios</button>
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
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>
        function vistaPrevia() {
            ['nombre1', 'nombre2', 'nombre3', 'nombre4'].forEach(function (id) {
                $('#vista-' + id).text($('#' + id).val());
            });
        }

        $(document).ready(vistaPrevia);

        function actualizar() {
            var gasolinera = $('#gasolinera').val().trim();

            if (gasolinera === '') {
                toastr.error('Nombre de la gasolinera es requerido');
                return;
            }

            openLoading();
            var formData = new FormData();
            formData.append('nombre1', $('#nombre1').val().trim());
            formData.append('nombre2', $('#nombre2').val().trim());
            formData.append('nombre3', $('#nombre3').val().trim());
            formData.append('nombre4', $('#nombre4').val().trim());
            formData.append('gasolinera', gasolinera);

            axios.post(url + '/cambio/nombres/actualizar', formData)
                .then((response) => {
                    closeLoading();
                    if (response.data.success === 1) {
                        toastr.success('Nombres actualizados');
                    } else {
                        toastr.error('Error al actualizar');
                    }
                })
                .catch(() => {
                    closeLoading();
                    toastr.error('Error al actualizar');
                });
        }
    </script>
@stop
