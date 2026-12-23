<?php

namespace App\Http\Controllers\Admin\Perfil;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class PerfilController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function indexEditarPerfil(){
        $usuario = auth()->user();

        return view('backend.admin.perfil.vistaperfil', compact('usuario'));
    }

    public function editarUsuario(Request $request){

        $regla = array(
            'password' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){return ['success' => 0];}

        $usuario = auth()->user();

        Usuario::where('id', $usuario->id)
            ->update(['password' => bcrypt($request->password)]);

        return ['success' => 1];
    }

    /** Cambiar el correo propio (sirve para recuperar la contraseña). Vacío lo quita. */
    public function editarCorreo(Request $request){
        $usuario = auth()->user();
        $email = mb_strtolower(trim((string) $request->email));

        if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150)) {
            return ['success' => 0];
        }
        if ($email !== '' && Usuario::where('email', $email)->where('id', '!=', $usuario->id)->exists()) {
            return ['success' => 2];
        }

        Usuario::where('id', $usuario->id)->update(['email' => $email === '' ? null : $email]);

        return ['success' => 1, 'email' => $email];
    }
}
