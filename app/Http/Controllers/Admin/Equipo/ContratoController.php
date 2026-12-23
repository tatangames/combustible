<?php

namespace App\Http\Controllers\Admin\Equipo;

use App\Http\Controllers\Controller;
use App\Models\Contratos;
use App\Models\ContratosDetalle;
use App\Models\Distritos;
use App\Models\TipoCombustible;
use App\Models\UnidadMedida;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ContratoController extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }

    public function indexContrato(){
        $arrayContratos = Contratos::orderBy('fecha_desde', 'DESC')->get();
        return view('backend.admin.configuracion.contrato.vistacontrato', compact('arrayContratos'));
    }

    // Marca el contrato contra el que se verifican las nuevas facturas (0 = ninguno)
    public function marcarVigente(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required|integer']);
        if ($validar->fails()){ return ['success' => 0];}

        if ((int) $request->id !== 0 && !Contratos::where('id', $request->id)->exists()) {
            return ['success' => 2];
        }

        DB::transaction(function () use ($request) {
            Contratos::where('vigente', 1)->update(['vigente' => 0]);
            if ((int) $request->id !== 0) {
                Contratos::where('id', $request->id)->update(['vigente' => 1]);
            }
        });

        return ['success' => 1];
    }

    public function tablaContrato(){
        $listado = Contratos::orderBy('fecha_desde', 'DESC')->get();

        // Totales por contrato: líneas de detalle, galones y monto vigentes
        $totales = DB::table('contratos_detalle')
            ->select('id_contratos', DB::raw('count(*) as lineas'), DB::raw('sum(cantidad) as galones'), DB::raw('sum(monto) as monto'))
            ->groupBy('id_contratos')->get()->keyBy('id_contratos');

        $aumentos = DB::table('contratos_aumento as a')
            ->join('contratos_detalle as d', 'd.id', '=', 'a.id_contrato_detalle')
            ->select('d.id_contratos', DB::raw('count(*) as total'))
            ->groupBy('d.id_contratos')->pluck('total', 'd.id_contratos');

        $hoy = date('Y-m-d');

        foreach ($listado as $item) {
            $item->fechaDesdeFormat = date("d-m-Y", strtotime($item->fecha_desde));
            $item->fechaHastaFormat = date("d-m-Y", strtotime($item->fecha_hasta));
            $item->enVigencia = $item->fecha_desde <= $hoy && $item->fecha_hasta >= $hoy;
            $item->vencido = $item->fecha_hasta < $hoy;

            $t = $totales[$item->id] ?? null;
            $item->lineas = $t ? (int) $t->lineas : 0;
            $item->galones = $t ? (float) $t->galones : 0;
            $item->monto = $t ? (float) $t->monto : 0;
            $item->aumentos = (int) ($aumentos[$item->id] ?? 0);
        }

        return view('backend.admin.configuracion.contrato.tablacontrato', compact('listado'));
    }

    private function reglasContrato(): array
    {
        return [
            'proveedor' => 'required|max:100',
            'procesoReferencia' => 'required|max:100',
            'proceso' => 'required|max:600',
            'ordenCompra' => 'nullable|max:100',
            'fechaDesde' => 'required|date',
            'fechaHasta' => 'required|date|after_or_equal:fechaDesde',
        ];
    }

    public function nuevoContrato(Request $request)
    {
        $validar = Validator::make($request->all(), $this->reglasContrato());

        if ($validar->fails()){ return ['success' => 0];}

        DB::beginTransaction();
        try {
            $registro = new Contratos();
            $registro->proveedor = $request->proveedor;
            $registro->proceso_ref = $request->procesoReferencia;
            $registro->nombre_proceso = $request->proceso;
            $registro->fecha_desde = $request->fechaDesde;
            $registro->fecha_hasta = $request->fechaHasta;
            $registro->orden_compra = $request->ordenCompra;
            $registro->save();

            DB::commit();
            return ['success' => 1, 'id' => $registro->id];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    public function informacionContrato(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required']);

        if ($validar->fails()){ return ['success' => 0];}

        if($lista = Contratos::where('id', $request->id)->first()){
            return ['success' => 1, 'info' => $lista];
        }else{
            return ['success' => 2];
        }
    }

    public function editarContrato(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required'] + $this->reglasContrato());

        if ($validar->fails()){ return ['success' => 0];}

        if(Contratos::where('id', $request->id)->first()){

            Contratos::where('id', $request->id)->update([
                'proveedor' => $request->proveedor,
                'proceso_ref' => $request->procesoReferencia,
                'nombre_proceso' => $request->proceso,
                'fecha_desde' => $request->fechaDesde,
                'fecha_hasta' => $request->fechaHasta,
                'orden_compra' => $request->ordenCompra,
            ]);

            return ['success' => 1];
        }else{
            return ['success' => 2];
        }
    }

    // borrar contrato: solo si todavía no tiene líneas de detalle
    public function borrarContrato(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required']);
        if ($validar->fails()){ return ['success' => 0];}

        $contrato = Contratos::where('id', $request->id)->first();
        if (!$contrato) { return ['success' => 2]; }

        if (ContratosDetalle::where('id_contratos', $contrato->id)->exists()) {
            return ['success' => 3];
        }

        if ($contrato->vigente) {
            return ['success' => 4];
        }

        $contrato->delete();
        return ['success' => 1];
    }



    //********** DETALLE ************************

    public function indexContratoDetalle($id)
    {
        $contrato = Contratos::findOrFail($id);
        $contrato->fechaDesdeFormat = date("d-m-Y", strtotime($contrato->fecha_desde));
        $contrato->fechaHastaFormat = date("d-m-Y", strtotime($contrato->fecha_hasta));

        $arrayDistritos = Distritos::orderBy('nombre', 'ASC')->get();
        $arrayCombustible = TipoCombustible::orderBy('nombre', 'ASC')->get();
        $arrayUnidad = UnidadMedida::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.configuracion.contrato.detalle.vistacontratodetalle', compact('id',
            'contrato', 'arrayDistritos', 'arrayCombustible', 'arrayUnidad'));
    }

    // Líneas del contrato con nombres y lo que suman sus aumentos
    private function lineasContrato($id)
    {
        return DB::table('contratos_detalle as d')
            ->join('distritos as di', 'di.id', '=', 'd.id_distrito')
            ->join('tipocombustible as tc', 'tc.id', '=', 'd.id_combustible')
            ->join('unidad_medida as um', 'um.id', '=', 'd.id_unidad')
            ->leftJoin(DB::raw('(select id_contrato_detalle, count(*) as num, sum(cantidad) as cantidad, sum(monto) as monto
                    from contratos_aumento group by id_contrato_detalle) as a'), 'a.id_contrato_detalle', '=', 'd.id')
            ->where('d.id_contratos', $id)
            ->orderBy('di.nombre')->orderBy('tc.nombre')
            ->select('d.*', 'di.nombre as nombreDistrito', 'tc.nombre as nombreCombustible', 'um.nombre as nombreUnidad',
                DB::raw('coalesce(a.num, 0) as numAumentos'),
                DB::raw('coalesce(a.cantidad, 0) as cantidadAumentos'),
                DB::raw('coalesce(a.monto, 0) as montoAumentos'))
            ->get();
    }

    public function tablaContratoDetalle($id)
    {
        $listado = $this->lineasContrato($id);

        $aumentos = DB::table('contratos_aumento as a')
            ->join('contratos_detalle as d', 'd.id', '=', 'a.id_contrato_detalle')
            ->join('distritos as di', 'di.id', '=', 'd.id_distrito')
            ->join('tipocombustible as tc', 'tc.id', '=', 'd.id_combustible')
            ->where('d.id_contratos', $id)
            ->orderBy('a.fecha', 'DESC')->orderBy('a.id', 'DESC')
            ->select('a.*', 'di.nombre as nombreDistrito', 'tc.nombre as nombreCombustible')
            ->get();

        foreach ($aumentos as $a) {
            $a->fechaFormat = date("d-m-Y", strtotime($a->fecha));
        }

        $totales = [
            'galones' => (float) $listado->sum('cantidad'),
            'monto' => (float) $listado->sum('monto'),
            'galonesAumento' => (float) $listado->sum('cantidadAumentos'),
            'montoAumento' => (float) $listado->sum('montoAumentos'),
        ];

        return view('backend.admin.configuracion.contrato.detalle.tablacontratodetalle', compact('listado', 'aumentos', 'totales'));
    }

    private function reglasDetalle(): array
    {
        return [
            'distrito' => 'required|exists:distritos,id',
            'combustible' => 'required|exists:tipocombustible,id',
            'unidad' => 'required|exists:unidad_medida,id',
            'codigo' => 'required|max:50',
            'cantidad' => 'required|numeric|gt:0',
            'monto' => 'required|numeric|gt:0',
        ];
    }

    public function nuevoContratoDetalle(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required|exists:contratos,id'] + $this->reglasDetalle());

        if ($validar->fails()){ return ['success' => 0];}

        DB::beginTransaction();
        try {

            // NO REPETIR DISTRITO CON COMBUSTIBLE DEL MISMO CONTRATO
            if(ContratosDetalle::where('id_contratos', $request->id)
                ->where('id_distrito', $request->distrito)
                ->where('id_combustible', $request->combustible)
                ->exists()){
                DB::rollback();
                return ['success' => 1];
            }

            $registro = new ContratosDetalle();
            $registro->id_contratos = $request->id;
            $registro->id_distrito = $request->distrito;
            $registro->id_combustible = $request->combustible;
            $registro->id_unidad = $request->unidad;
            $registro->codigo = $request->codigo;
            $registro->cantidad = $request->cantidad;
            $registro->monto = $request->monto;
            $registro->save();

            DB::commit();
            return ['success' => 2];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    // información de una línea: devuelve lo contratado originalmente (sin los aumentos)
    public function informacionContratoDetalle(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required']);
        if ($validar->fails()){ return ['success' => 0];}

        $info = ContratosDetalle::where('id', $request->id)->first();
        if (!$info) { return ['success' => 2]; }

        $aum = DB::table('contratos_aumento')->where('id_contrato_detalle', $info->id)
            ->selectRaw('coalesce(sum(cantidad),0) as cantidad, coalesce(sum(monto),0) as monto')->first();

        $info->cantidad_original = round((float) $info->cantidad - (float) $aum->cantidad, 4);
        $info->monto_original = round((float) $info->monto - (float) $aum->monto, 2);

        return ['success' => 1, 'info' => $info];
    }

    // editar línea: se editan los valores originales; los aumentos se vuelven a sumar
    public function editarContratoDetalle(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required'] + $this->reglasDetalle());
        if ($validar->fails()){ return ['success' => 0];}

        $info = ContratosDetalle::where('id', $request->id)->first();
        if (!$info) { return ['success' => 2]; }

        if (ContratosDetalle::where('id_contratos', $info->id_contratos)
            ->where('id_distrito', $request->distrito)
            ->where('id_combustible', $request->combustible)
            ->where('id', '!=', $info->id)
            ->exists()) {
            return ['success' => 3];
        }

        DB::beginTransaction();
        try {
            $aum = DB::table('contratos_aumento')->where('id_contrato_detalle', $info->id)
                ->selectRaw('coalesce(sum(cantidad),0) as cantidad, coalesce(sum(monto),0) as monto')->first();

            ContratosDetalle::where('id', $info->id)->update([
                'id_distrito' => $request->distrito,
                'id_combustible' => $request->combustible,
                'id_unidad' => $request->unidad,
                'codigo' => $request->codigo,
                'cantidad' => round((float) $request->cantidad + (float) $aum->cantidad, 4),
                'monto' => round((float) $request->monto + (float) $aum->monto, 2),
            ]);

            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    // borrar línea: no se permite si tiene aumentos registrados
    public function borrarContratoDetalle(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required']);
        if ($validar->fails()){ return ['success' => 0];}

        if (DB::table('contratos_aumento')->where('id_contrato_detalle', $request->id)->exists()) {
            return ['success' => 3];
        }

        ContratosDetalle::where('id', $request->id)->delete();

        return ['success' => 1];
    }



    //********** AUMENTOS ************************

    // registra un aumento y lo suma a la línea del contrato
    public function nuevoAumento(Request $request)
    {
        $validar = Validator::make($request->all(), [
            'detalle' => 'required|exists:contratos_detalle,id',
            'fecha' => 'required|date',
            'cantidad' => 'required|numeric|min:0',
            'monto' => 'required|numeric|min:0',
            'descripcion' => 'nullable|max:300',
        ]);

        if ($validar->fails()){ return ['success' => 0];}

        if ((float) $request->cantidad <= 0 && (float) $request->monto <= 0) {
            return ['success' => 0];
        }

        DB::beginTransaction();
        try {
            DB::table('contratos_aumento')->insert([
                'id_contrato_detalle' => $request->detalle,
                'fecha' => $request->fecha,
                'cantidad' => $request->cantidad,
                'monto' => $request->monto,
                'descripcion' => $request->descripcion,
            ]);

            ContratosDetalle::where('id', $request->detalle)->update([
                'cantidad' => DB::raw('cantidad + ' . (float) $request->cantidad),
                'monto' => DB::raw('monto + ' . (float) $request->monto),
            ]);

            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

    // elimina un aumento y lo resta de la línea del contrato
    public function borrarAumento(Request $request)
    {
        $validar = Validator::make($request->all(), ['id' => 'required']);
        if ($validar->fails()){ return ['success' => 0];}

        $aumento = DB::table('contratos_aumento')->where('id', $request->id)->first();
        if (!$aumento) { return ['success' => 2]; }

        DB::beginTransaction();
        try {
            ContratosDetalle::where('id', $aumento->id_contrato_detalle)->update([
                'cantidad' => DB::raw('cantidad - ' . (float) $aumento->cantidad),
                'monto' => DB::raw('monto - ' . (float) $aumento->monto),
            ]);

            DB::table('contratos_aumento')->where('id', $aumento->id)->delete();

            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }

}
