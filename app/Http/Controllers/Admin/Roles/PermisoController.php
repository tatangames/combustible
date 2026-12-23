<?php

namespace App\Http\Controllers\Admin\Roles;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermisoController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function index(){
        $roles = Role::all()->pluck('name', 'id');

        return view('backend.admin.rolesypermisos.permisos', compact('roles'));
    }

    public function tablaUsuarios(){
        $idActual = Auth::id();

        $usuarios = Usuario::with('roles')->orderBy('id', 'ASC')->get()
            ->each(function ($u) use ($idActual) {
                $u->esActual = $u->id === $idActual;
            });

        return view('backend.admin.rolesypermisos.tabla.tablapermisos', compact('usuarios'));
    }

    public function borrarUsuario(Request $request){
        $usuario = Usuario::find($request->id);

        if (!$usuario) {
            return ['success' => 0];
        }
        if ($usuario->id === Auth::id()) {
            return ['success' => 3];
        }

        $usuario->syncRoles([]);
        $usuario->syncPermissions([]);
        $usuario->delete();

        return ['success' => 1];
    }

    public function nuevoUsuario(Request $request){

        if(Usuario::where('usuario', $request->usuario)->first()){
            return ['success' => 1];
        }

        $email = $this->correo($request);
        if ($email === false || ($email !== null && Usuario::where('email', $email)->exists())) {
            return ['success' => 4];
        }

        DB::beginTransaction();
        try {

            $registro = new Usuario();
            $registro->nombre = $request->nombre;
            $registro->usuario = $request->usuario;
            $registro->email = $email;
            $registro->password = bcrypt($request->password);
            $registro->activo = 1;
            $registro->save();

            $role = Role::findById($request->rol);
            $registro->assignRole($role->name);

            DB::commit();
            return ['success' => 2];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    public function infoUsuario(Request $request){
        if($info = Usuario::where('id', $request->id)->first()){

            $roles = Role::all()->pluck('name', 'id');

            $idrol = $info->roles->pluck('id');

            return ['success' => 1,
                'info' => $info,
                'roles' => $roles,
                'idrol' => $idrol];

        }else{
            return ['success' => 2];
        }
    }

    public function editarUsuario(Request $request){

        if(Usuario::where('id', $request->id)->first()){

            if(Usuario::where('usuario', $request->usuario)
                ->where('id', '!=', $request->id)->first()){
                return ['success' => 1];
            }

            $email = $this->correo($request);
            if ($email === false || ($email !== null && Usuario::where('email', $email)
                    ->where('id', '!=', $request->id)->exists())) {
                return ['success' => 4];
            }

            $usuario = Usuario::find($request->id);
            $usuario->nombre = $request->nombre;
            $usuario->usuario = $request->usuario;
            $usuario->email = $email;
            $usuario->activo = $request->toggle;

            if($request->password != null){
                $usuario->password = bcrypt($request->password);
            }

            $role = Role::findById($request->rol);
            $usuario->syncRoles($role->name);

            $usuario->save();

            return ['success' => 2];
        }else{
            return ['success' => 3];
        }
    }

    public function nuevoRol(Request $request){

        $regla = array(
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){return ['success' => 0];}

        // verificar si existe el rol
        if(Role::where('name', $request->nombre)->first()){
            return ['success' => 1];
        }

        Role::create(['name' => $request->nombre]);

        return ['success' => 2];
    }



    public function nuevoPermisoExtra(Request $request){

        // verificar si existe el permiso
        if(Permission::where('name', $request->nombre)->first()){
            return ['success' => 1];
        }

        Permission::create(['name' => $request->nombre, 'description' => $request->descripcion]);

        return ['success' => 2];
    }

    public function borrarPermisoGlobal(Request $request){

        // buscamos el permiso el cual queremos eliminar
        $permission = Permission::findById($request->idpermiso)->delete();

        return ['success' => 1];
    }

    /** Correo opcional: null si viene vacío, false si no es válido. */
    private function correo(Request $request)
    {
        $email = mb_strtolower(trim((string) $request->input('email')));
        if ($email === '') {
            return null;
        }
        return filter_var($email, FILTER_VALIDATE_EMAIL) && mb_strlen($email) <= 150 ? $email : false;
    }
}
