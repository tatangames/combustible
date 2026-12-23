<?php

namespace App\Http\Controllers\Admin\Fondos;

use App\Http\Controllers\Controller;
use App\Models\Distritos;
use App\Models\TipoFondos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class FondosController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function indexTipoFondos(){
        return view('backend.admin.configuracion.fondos.vistafondos');
    }

    public function tablaTipoFondos(){

        $listado = TipoFondos::orderBy('nombre', 'ASC')->get();

        // Facturas que usan cada fondo
        $usos = DB::table('facturacion')->select('id_fondos', DB::raw('count(*) as total'))
            ->groupBy('id_fondos')->pluck('total', 'id_fondos');

        foreach ($listado as $dato) {
            $dato->usos = (int) ($usos[$dato->id] ?? 0);
        }

        return view('backend.admin.configuracion.fondos.tablafondos', compact('listado'));
    }

    public function nuevoTipoFondos(Request $request){

        $regla = array(
            'nombre' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        DB::beginTransaction();
        try {

            $registro = new TipoFondos();
            $registro->nombre = $request->nombre;
            $registro->save();

            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    // informacion
    public function informacionTipoFondos(Request $request){
        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if($lista = TipoFondos::where('id', $request->id)->first()){

            return ['success' => 1, 'info' => $lista];
        }else{
            return ['success' => 2];
        }
    }

    // editar
    public function actualizarTipoFondos(Request $request){

        $regla = array(
            'id' => 'required',
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if(TipoFondos::where('id', $request->id)->first()){

            TipoFondos::where('id', $request->id)->update([
                'nombre' => $request->nombre,
            ]);

            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }




    // borrar: solo si el fondo no se ha usado en ninguna factura
    public function borrarTipoFondos(Request $request){

        $validar = Validator::make($request->all(), ['id' => 'required']);
        if ($validar->fails()){ return ['success' => 0];}

        $fondo = TipoFondos::where('id', $request->id)->first();
        if (!$fondo) { return ['success' => 2]; }

        if (DB::table('facturacion')->where('id_fondos', $fondo->id)->exists()) {
            return ['success' => 3];
        }

        $fondo->delete();
        return ['success' => 1];
    }


    // ***************************** DISTRITOS  *************************************


    public function indexDistritos(){
        return view('backend.admin.configuracion.distritos.vistadistrito');
    }

    public function tablaDistritos(){

        $listado = Distritos::orderBy('nombre', 'ASC')->get();

        // Facturas y detalles de contrato que usan cada distrito
        $facturas = DB::table('facturacion')->select('id_distrito', DB::raw('count(*) as total'))
            ->groupBy('id_distrito')->pluck('total', 'id_distrito');
        $contratos = DB::table('contratos_detalle')->select('id_distrito', DB::raw('count(*) as total'))
            ->groupBy('id_distrito')->pluck('total', 'id_distrito');

        foreach ($listado as $dato) {
            $dato->facturas = (int) ($facturas[$dato->id] ?? 0);
            $dato->contratos = (int) ($contratos[$dato->id] ?? 0);
        }

        return view('backend.admin.configuracion.distritos.tabladistrito', compact('listado'));
    }

    public function nuevoDistritos(Request $request){

        $regla = array(
            'nombre' => 'required'
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        DB::beginTransaction();
        try {
            $registro = new Distritos();
            $registro->nombre = $request->nombre;
            $registro->save();

            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    // informacion
    public function informacionDistritos(Request $request){
        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if($lista = Distritos::where('id', $request->id)->first()){

            return ['success' => 1, 'info' => $lista];
        }else{
            return ['success' => 2];
        }
    }

    // editar
    public function actualizarDistritos(Request $request){

        $regla = array(
            'id' => 'required',
            'nombre' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if(Distritos::where('id', $request->id)->first()){

            Distritos::where('id', $request->id)->update([
                'nombre' => $request->nombre,
            ]);

            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    // borrar: solo si el distrito no se ha usado en facturas ni en contratos
    public function borrarDistritos(Request $request){

        $validar = Validator::make($request->all(), ['id' => 'required']);
        if ($validar->fails()){ return ['success' => 0];}

        $distrito = Distritos::where('id', $request->id)->first();
        if (!$distrito) { return ['success' => 2]; }

        $enUso = DB::table('facturacion')->where('id_distrito', $distrito->id)->exists()
            || DB::table('contratos_detalle')->where('id_distrito', $distrito->id)->exists();

        if ($enUso) { return ['success' => 3]; }

        $distrito->delete();
        return ['success' => 1];
    }

}
