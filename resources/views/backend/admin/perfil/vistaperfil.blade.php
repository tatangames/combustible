@extends('backend.layouts.app')

@section('title', 'Editar Perfil')

@section('css')
    <link href="{{ asset('css/dataTables.bootstrap4.css') }}" type="text/css" rel="stylesheet" />
    <link href="{{ asset('css/toastr.min.css') }}" type="text/css" rel="stylesheet" />
@stop

@section('content')

<section class="content-header">
    <div class="container-fluid">
        <div class="col-sm-12">
            <h1>Perfil de Usuario</h1>
        </div>

    </div>
</section>

<section class="content">
    <div class="container-fluid" style="margin-left: 15px">
        <div class="row">
            <div class="col-md-6">
                <div class="card card-gray-dark">
                    <div class="card-header">
                        <h3 class="card-title">Formulario</h3>
                    </div>
                    <form>
                        <div class="card-body">

                            <div class="form-group">
                                <label>Usuario</label>
                                <input type="text" class="form-control" disabled value="{{ $usuario->usuario }}">
                            </div>

                            <div class="form-group">
                                <label>Nueva Contraseña</label>
                                <input type="text" maxlength="16" class="form-control" id="password" placeholder="Contraseña">
                            </div>

                            <div class="form-group">
                                <label>Repetir Contraseña</label>
                                <input type="text" maxlength="16" class="form-control" id="password1" placeholder="Contraseña">
                            </div>

                        </div>

                        <div class="card-footer" style="float: right;">
                            <button type="button" class="btn btn-primary" onclick="actualizar()">Actualizar</button>
                        </div>
                    </form>
                </div>

            </div>

            <div class="col-md-6">
                <div class="card card-gray-dark">
                    <div class="card-header">
                        <h3 class="card-title"><i class="fas fa-envelope mr-2"></i>Correo de recuperación</h3>
                    </div>
                    <form onsubmit="event.preventDefault(); guardarCorreo();" novalidate>
                        <div class="card-body">
                            @unless($usuario->email)
                                <div class="alert alert-warning py-2 mb-3" id="aviso-sin-correo">
                                    <i class="fas fa-exclamation-triangle mr-1"></i>
                                    Sin correo no podrá recuperar su contraseña si la olvida.
                                </div>
                            @endunless
                            <div class="form-group">
                                <label for="email">Correo</label>
                                <input type="email" maxlength="150" class="form-control" id="email" value="{{ $usuario->email }}"
                                       placeholder="nombre@dominio.com" autocomplete="email">
                                <small class="form-text text-muted">Se usa para enviarle el enlace de "¿Olvidó su contraseña?". Déjelo vacío para quitarlo.</small>
                            </div>
                        </div>
                        <div class="card-footer text-right">
                            <button type="submit" class="btn btn-primary" id="btn-correo">
                                <i class="fas fa-save mr-1"></i> Guardar correo
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

@stop
@section('js')

    <script src="{{ asset('js/jquery.dataTables.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/dataTables.bootstrap4.js') }}" type="text/javascript"></script>

    <script src="{{ asset('js/toastr.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/axios.min.js') }}" type="text/javascript"></script>
    <script src="{{ asset('js/sweetalert2.all.min.js') }}"></script>
    <script src="{{ asset('js/alertaPersonalizada.js') }}"></script>

    <script>

        function abrirModalAgregar(){
            document.getElementById("formulario-nuevo").reset();
            $('#modalAgregar').modal('show');
        }

        function guardarCorreo() {
            var email = document.getElementById('email').value.trim();

            if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                toastr.error('Correo no válido, ejemplo: nombre@dominio.com');
                return;
            }

            var btn = document.getElementById('btn-correo');
            btn.disabled = true;

            let formData = new FormData();
            formData.append('email', email);

            axios.post(url+'/editar-perfil/correo', formData)
                .then((response) => {
                    if (response.data.success === 1) {
                        toastr.success(response.data.email ? 'Correo guardado' : 'Correo quitado');
                        document.getElementById('email').value = response.data.email;
                        var aviso = document.getElementById('aviso-sin-correo');
                        if (aviso) aviso.style.display = response.data.email ? 'none' : '';
                    } else if (response.data.success === 2) {
                        toastr.error('Ese correo ya está registrado en otro usuario');
                    } else {
                        toastr.error('Correo no válido');
                    }
                })
                .catch(() => { toastr.error('No se pudo guardar el correo'); })
                .finally(() => { btn.disabled = false; });
        }

        function actualizar(){
            var passwordNueva = document.getElementById('password').value;
            var passwordRepetida = document.getElementById('password1').value;

            if(passwordNueva === ''){
                toastr.error('Contraseña nueva es requerida');
                return;
            }

            if(passwordRepetida === ''){
                toastr.error('Contraseña repetida es requerida');
                return;
            }

            if(passwordNueva.length > 16){
                toastr.error('Máximo 16 caracteres para contraseña nueva');
                return;
            }

            if(passwordNueva.length < 4){
                toastr.error('Mínimo 4 caracteres para contraseña nueva');
                return;
            }

            if(passwordRepetida.length > 16){
                toastr.error('Máximo 16 caracteres para contraseña repetida');
                return;
            }

            if(passwordRepetida.length < 4){
                toastr.error('Mínimo 4 caracteres para contraseña repetida');
                return;
            }

            if(passwordNueva !== passwordRepetida){
                toastr.error('Las contraseñas no coinciden');
                return;
            }

            openLoading()
            var formData = new FormData();
            formData.append('password', passwordNueva);

            axios.post(url+'/editar-perfil/actualizar', formData, {
            })
                .then((response) => {
                    closeLoading()

                    if (response.data.success === 1) {
                        toastr.success('Contraseña Actualizada');
                        $('#modalEditar').modal('hide');
                        document.getElementById('password').value = '';
                        document.getElementById('password1').value = '';
                    }
                    else {
                        toastr.error('error al actualizar');
                    }
                })
                .catch((error) => {
                    closeLoading();
                    toastr.error('error al actualizar');
                });
        }


    </script>



@stop
