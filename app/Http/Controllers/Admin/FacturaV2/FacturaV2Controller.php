<?php

namespace App\Http\Controllers\Admin\FacturaV2;

use App\Http\Controllers\Controller;
use App\Models\Distritos;
use App\Models\Equipo;
use App\Models\Extras;
use App\Models\Facturacion;
use App\Models\LugarLLenado;
use App\Models\TipoCombustible;
use App\Models\TipoFondos;
use App\Exports\ListadoFacturasExcel;
use App\Services\SaldoContrato;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class FacturaV2Controller extends Controller
{

    public function __construct(){
        $this->middleware('auth');
    }

    public function indexFactura(){
        $fechaActual = Carbon::now('America/El_Salvador');

        $arrayCombus = TipoCombustible::orderBy('nombre', 'ASC')->get();
        $arrayEquipos = Equipo::orderBy('nombre', 'ASC')->get();
        $arrayDistritos = Distritos::orderBy('nombre', 'ASC')
            ->whereNotIn('id', [5]) // NO QUIERO VER DISTRITO SANTA ANA NORTE
            ->get();
        $arrayTipoFondos = TipoFondos::orderBy('nombre', 'ASC')->get();
        $arrayLugarLlenado = LugarLlenado::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.facturav2.nueva.nuevafacturav2',
            compact('fechaActual', 'arrayCombus', 'arrayEquipos',
            'arrayDistritos', 'arrayTipoFondos', 'arrayLugarLlenado'));
    }

    // Saldo del contrato vigente (para la leyenda de Nueva Factura)
    public function saldoContratoVigente()
    {
        $contrato = SaldoContrato::vigente();
        if (!$contrato) { return ['success' => 1, 'contrato' => null]; }

        return [
            'success' => 1,
            'contrato' => [
                'proceso_ref' => $contrato->proceso_ref,
                'proveedor' => $contrato->proveedor,
                'fecha_desde' => $contrato->fecha_desde,
                'fecha_hasta' => $contrato->fecha_hasta,
                'desde' => date('d-m-Y', strtotime($contrato->fecha_desde)),
                'hasta' => date('d-m-Y', strtotime($contrato->fecha_hasta)),
            ],
            'saldo' => array_values(SaldoContrato::calcular($contrato)),
        ];
    }

    /**
     * Verifica la factura contra el contrato vigente.
     * Devuelve null si no hay nada que advertir, o un arreglo con el motivo.
     */
    private function verificarContrato(Request $request)
    {
        $contrato = SaldoContrato::vigente();
        if (!$contrato || !SaldoContrato::dentroDeVigencia($contrato, $request->fecha)) {
            return null;
        }

        $saldo = SaldoContrato::calcular($contrato);
        $linea = $saldo[(int) $request->producto] ?? null;

        if (!$linea) {
            return ['motivo' => 'sin_linea', 'contrato' => $contrato->proceso_ref];
        }

        $galones = (float) $request->galones;
        $total = round($galones * (float) $request->unitario, 2);

        $faltaGalones = $galones > $linea->restante + 0.0005;
        $faltaDinero = $linea->tiene_monto && $total > $linea->dinero_restante + 0.005;

        if (!$faltaGalones && !$faltaDinero) {
            return null;
        }

        return [
            'motivo' => 'excede',
            'contrato' => $contrato->proceso_ref,
            'combustible' => $linea->combustible,
            'falta_galones' => $faltaGalones,
            'falta_dinero' => $faltaDinero,
            'restante' => $linea->restante,
            'dinero_restante' => $linea->dinero_restante,
            'galones' => $galones,
            'total' => $total,
        ];
    }



    public function nuevoFactura(Request $request){

        $regla = array(
            'numfactura' => 'required',
            'fecha' => 'required',
            'producto' => 'required',
            'galones' => 'required',
            'unitario' => 'required',
            'fondos' => 'required',
            'distrito' => 'required',
        );

        // equipo, km, descripcion

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        // Verificación contra el contrato vigente: si no alcanza, se avisa y
        // solo se registra si el usuario confirma (forzar = 1)
        if (!$request->boolean('forzar')) {
            if ($aviso = $this->verificarContrato($request)) {
                return ['success' => 4, 'aviso' => $aviso];
            }
        }

        DB::beginTransaction();
        try {

            $infoExtras = Extras::where('id', 1)->first();


            $registro = new Facturacion();
            $registro->id_equipo = $request->equipo;
            $registro->id_tipocombustible = $request->producto;
            $registro->numero_factura = $request->numfactura;
            $registro->fecha = $request->fecha;
            $registro->cantidad = $request->galones;
            $registro->unitario = $request->unitario;
            $registro->km = $request->km;
            $registro->descripcion = $request->descripcion;
            $registro->id_fondos = $request->fondos;
            $registro->id_distrito = $request->distrito;

            $registro->encargado_nombre = $infoExtras->nombre1;
            $registro->encargado_cargo = $infoExtras->nombre2;

            $registro->jefe_nombre = $infoExtras->nombre3;
            $registro->jefe_cargo = $infoExtras->nombre4;
            $registro->gasolinera = $infoExtras->nombre_gasolinera;

            $registro->id_lugarllenado = $request->lugarllenado;

            $registro->save();

            DB::commit();
            return ['success' => 1];

        }catch(\Throwable $e){
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }




    public function indexFacturacion()
    {
        $arrayEquipos = Equipo::orderBy('nombre', 'ASC')->get();
        $arrayLlenado = LugarLLenado::orderBy('nombre', 'ASC')->get();
        $arrayCombus = TipoCombustible::orderBy('nombre', 'ASC')->get();
        $arrayDistritos = Distritos::orderBy('nombre', 'ASC')->get();
        $arrayFondos = TipoFondos::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.facturav2.vistafacturav2', compact('arrayEquipos', 'arrayLlenado',
            'arrayCombus', 'arrayDistritos', 'arrayFondos'));
    }

    /**
     * Consulta base del listado con los filtros del formulario
     * (equipo, producto, distrito, fondos, lugar de llenado, fechas y texto).
     */
    private function consultaFacturas(Request $request)
    {
        $q = DB::table('facturacion as f')
            ->join('equipos as e', 'e.id', '=', 'f.id_equipo')
            ->join('tipocombustible as tc', 'tc.id', '=', 'f.id_tipocombustible')
            ->leftJoin('distritos as d', 'd.id', '=', 'f.id_distrito')
            ->leftJoin('tipo_fondos as tf', 'tf.id', '=', 'f.id_fondos')
            ->leftJoin('lugar_llenado as ll', 'll.id', '=', 'f.id_lugarllenado');

        foreach (['equipo' => 'f.id_equipo', 'producto' => 'f.id_tipocombustible', 'distrito' => 'f.id_distrito',
                     'fondos' => 'f.id_fondos', 'lugar' => 'f.id_lugarllenado'] as $param => $columna) {
            $valor = $request->input($param);
            if ($valor !== null && $valor !== '' && $valor !== '0') {
                $q->where($columna, $valor);
            }
        }

        if ($request->filled('desde')) { $q->where('f.fecha', '>=', $request->input('desde')); }
        if ($request->filled('hasta')) { $q->where('f.fecha', '<=', $request->input('hasta')); }

        $texto = trim((string) $request->input('buscar', data_get($request->input('search'), 'value', '')));
        if ($texto !== '') {
            $q->where(function ($w) use ($texto) {
                $like = '%' . $texto . '%';
                $w->where('f.numero_factura', 'like', $like)
                    ->orWhere('e.nombre', 'like', $like)
                    ->orWhere('e.placa', 'like', $like)
                    ->orWhere('f.descripcion', 'like', $like)
                    ->orWhere('f.km', 'like', $like);
            });
        }

        return $q;
    }

    private function columnasFacturas()
    {
        return [
            'f.id', 'f.fecha', 'f.numero_factura', 'f.cantidad', 'f.unitario', 'f.km', 'f.descripcion',
            'e.nombre as equipo', 'e.placa', 'tc.nombre as producto', 'd.nombre as distrito',
            'tf.nombre as fondos', 'll.nombre as lugar',
            DB::raw('ROUND(f.cantidad * f.unitario, 2) as total'),
        ];
    }

    // Datos para DataTables (procesamiento en el servidor: pagina, ordena y busca en la base)
    public function datosFacturacion(Request $request)
    {
        $base = $this->consultaFacturas($request);

        $totales = (clone $base)->selectRaw('COUNT(*) as facturas, COALESCE(SUM(f.cantidad),0) as galones,
                COALESCE(SUM(ROUND(f.cantidad * f.unitario, 2)),0) as monto')->first();

        $ordenables = [0 => 'f.fecha', 1 => 'f.numero_factura', 2 => 'e.nombre', 3 => 'tc.nombre',
            4 => 'd.nombre', 5 => 'f.cantidad', 6 => 'f.unitario', 7 => 'total', 8 => 'll.nombre'];
        $col = (int) data_get($request->input('order'), '0.column', 0);
        $dir = data_get($request->input('order'), '0.dir', 'desc') === 'asc' ? 'asc' : 'desc';

        $filas = (clone $base)->select($this->columnasFacturas())
            ->orderBy($ordenables[$col] ?? 'f.fecha', $dir)
            ->orderBy('f.id', 'desc')
            ->offset(max(0, (int) $request->input('start', 0)))
            ->limit(min(500, max(1, (int) $request->input('length', 25))))
            ->get();

        foreach ($filas as $f) {
            $f->fechaFormat = date('d-m-Y', strtotime($f->fecha));
        }

        return [
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => DB::table('facturacion')->count(),
            'recordsFiltered' => (int) $totales->facturas,
            'data' => $filas,
            'totales' => [
                'facturas' => (int) $totales->facturas,
                'galones' => (float) $totales->galones,
                'monto' => (float) $totales->monto,
            ],
        ];
    }

    // Texto con los filtros aplicados (encabezado de PDF y Excel)
    private function descripcionFiltros(Request $request): array
    {
        $partes = [];
        if ($request->filled('desde') || $request->filled('hasta')) {
            $partes[] = 'Fechas: ' . ($request->filled('desde') ? date('d-m-Y', strtotime($request->desde)) : 'inicio')
                . ' al ' . ($request->filled('hasta') ? date('d-m-Y', strtotime($request->hasta)) : 'hoy');
        }
        $nombres = [
            'equipo' => [Equipo::class, 'Equipo'], 'producto' => [TipoCombustible::class, 'Producto'],
            'distrito' => [Distritos::class, 'Distrito'], 'fondos' => [TipoFondos::class, 'Fondos'],
            'lugar' => [LugarLLenado::class, 'Lugar de llenado'],
        ];
        foreach ($nombres as $param => [$modelo, $etiqueta]) {
            $v = $request->input($param);
            if ($v && $v !== '0' && ($m = $modelo::find($v))) { $partes[] = $etiqueta . ': ' . $m->nombre; }
        }
        if ($request->filled('buscar')) { $partes[] = 'Búsqueda: "' . $request->buscar . '"'; }
        return $partes;
    }

    public function pdfFacturacion(Request $request)
    {
        $limite = 5000;
        $base = $this->consultaFacturas($request);
        $totales = (clone $base)->selectRaw('COUNT(*) as facturas, COALESCE(SUM(f.cantidad),0) as galones,
                COALESCE(SUM(ROUND(f.cantidad * f.unitario, 2)),0) as monto')->first();
        $porProducto = $this->resumenPorProducto($base);
        $listado = (clone $base)->select($this->columnasFacturas())
            ->orderBy('f.fecha', 'desc')->orderBy('f.id', 'desc')->limit($limite)->get();

        $filtros = $this->descripcionFiltros($request);
        $fechaGenerado = Carbon::now('America/El_Salvador')->format('d-m-Y h:i A');
        $recortado = $totales->facturas > $limite;

        @set_time_limit(300);
        ini_set('memory_limit', '1024M');

        $html = view('backend.admin.facturav2.pdffacturav2',
            compact('listado', 'totales', 'porProducto', 'filtros', 'fechaGenerado', 'recortado', 'limite'))->render();

        $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir(), 'format' => 'LETTER-L',
            'margin_left' => 10, 'margin_right' => 10, 'margin_top' => 12, 'margin_bottom' => 12]);
        $mpdf->SetTitle('Listado de facturas');
        $mpdf->showImageErrors = false;
        $mpdf->setFooter('Página {PAGENO} de {nbpg}');
        $mpdf->WriteHTML($html);

        return response($mpdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="facturas.pdf"',
        ]);
    }

    private function resumenPorProducto($base)
    {
        return (clone $base)->selectRaw('tc.nombre as producto, COUNT(*) as facturas,
                COALESCE(SUM(f.cantidad),0) as galones, COALESCE(SUM(ROUND(f.cantidad * f.unitario, 2)),0) as monto')
            ->groupBy('tc.id', 'tc.nombre')->orderBy('tc.nombre')->get();
    }

    public function excelFacturacion(Request $request)
    {
        $base = $this->consultaFacturas($request);
        $porProducto = $this->resumenPorProducto($base);
        $consulta = (clone $base)->select($this->columnasFacturas())
            ->orderBy('f.fecha', 'desc')->orderBy('f.id', 'desc');

        return Excel::download(new ListadoFacturasExcel($consulta, $this->descripcionFiltros($request), $porProducto),
            'facturas_' . date('Y-m-d') . '.xlsx');
    }


    public function tablaFacturacion(Request $request)
    {
        $equipo     = $request->query('equipo', '0');
        $fechaDesde = $request->query('desde');
        $fechaHasta = $request->query('hasta');

        $query = Facturacion::orderBy('fecha', 'DESC');

        if ($equipo && $equipo !== '0') {
            $query->where('id_equipo', $equipo);
        }

        if ($fechaDesde) {
            $query->whereDate('fecha', '>=', $fechaDesde);
        }

        if ($fechaHasta) {
            $query->whereDate('fecha', '<=', $fechaHasta);
        }

        $listado = $query->limit(5000)->get();

        foreach ($listado as $dato) {
            $dato->fechaFormat  = date("d-m-Y", strtotime($dato->fecha));
            $dato->precioFormat = '$ ' . number_format((float)$dato->unitario, 2, '.', ',');

            $infoEquipo = Equipo::where('id', $dato->id_equipo)->first();
            $dato->nombreEquipo = $infoEquipo->nombre;
            $dato->placaEquipo  = $infoEquipo->placa;

            $infoCombustible = TipoCombustible::where('id', $dato->id_tipocombustible)->first();
            $dato->tipoCombustible = $infoCombustible->nombre;

            $dato->distrito = "";
            $dato->fondos   = "";
            if ($infoDistrito = Distritos::where('id', $dato->id_distrito)->first()) {
                $dato->distrito = $infoDistrito->nombre;
            }
            if ($infoFondo = TipoFondos::where('id', $dato->id_fondos)->first()) {
                $dato->fondos = $infoFondo->nombre;
            }

            $dato->nombreLugarLlenado = "";
            if ($dato->id_lugarllenado && $infoLugar = LugarLLenado::where('id', $dato->id_lugarllenado)->first()) {
                $dato->nombreLugarLlenado = $infoLugar->nombre;
            }
        }

        return view('backend.admin.facturav2.tablafacturav2', compact('listado'));
    }





    public function tablaFacturacionTabla()
    {
        $listado = Facturacion::orderBy('fecha', 'DESC')
            ->limit(5000)
            ->get();

        foreach ($listado as $dato) {
            $dato->fechaFormat  = date("d-m-Y", strtotime($dato->fecha));
            $dato->precioFormat = '$ ' . number_format((float)$dato->unitario, 2, '.', ',');

            $infoEquipo = Equipo::where('id', $dato->id_equipo)->first();
            $dato->nombreEquipo = $infoEquipo->nombre;
            $dato->placaEquipo  = $infoEquipo->placa;

            $infoCombustible = TipoCombustible::where('id', $dato->id_tipocombustible)->first();
            $dato->tipoCombustible = $infoCombustible->nombre;

            $nombreDistrito = "";
            $nombreFondo    = "";
            if ($infoDistrito = Distritos::where('id', $dato->id_distrito)->first()) {
                $nombreDistrito = $infoDistrito->nombre;
            }
            if ($infoFondo = TipoFondos::where('id', $dato->id_fondos)->first()) {
                $nombreFondo = $infoFondo->nombre;
            }

            $dato->distrito = $nombreDistrito;
            $dato->fondos   = $nombreFondo;

            // Lugar de llenado
            $dato->nombreLugarLlenado = "";
            if ($dato->id_lugarllenado && $infoLugar = LugarLLenado::where('id', $dato->id_lugarllenado)->first()) {
                $dato->nombreLugarLlenado = $infoLugar->nombre;
            }
        }

        return view('backend.admin.facturav2.tablafacturav2', compact('listado'));
    }

    public function tablaFacturacionTablaFiltro($filtro)
    {
        if ($filtro == '0') {
            $listado = Facturacion::orderBy('fecha', 'DESC')->get();
        } else {
            $listado = Facturacion::where('id_equipo', $filtro)->orderBy('fecha', 'DESC')->get();
        }

        foreach ($listado as $dato) {
            $dato->fechaFormat  = date("d-m-Y", strtotime($dato->fecha));
            $dato->precioFormat = '$ ' . number_format((float)$dato->unitario, 2, '.', ',');

            $infoEquipo = Equipo::where('id', $dato->id_equipo)->first();
            $dato->nombreEquipo = $infoEquipo->nombre;
            $dato->placaEquipo  = $infoEquipo->placa;

            $infoCombustible = TipoCombustible::where('id', $dato->id_tipocombustible)->first();
            $dato->tipoCombustible = $infoCombustible->nombre;

            // Lugar de llenado
            $dato->nombreLugarLlenado = "";
            if ($dato->id_lugarllenado && $infoLugar = LugarLLenado::where('id', $dato->id_lugarllenado)->first()) {
                $dato->nombreLugarLlenado = $infoLugar->nombre;
            }
        }

        return view('backend.admin.facturav2.tablafacturav2', compact('listado'));
    }







    public function informacionFactura(Request $request)
    {
        $regla = ['id' => 'required'];
        $validar = Validator::make($request->all(), $regla);
        if ($validar->fails()) { return ['success' => 0]; }

        if ($info = Facturacion::where('id', $request->id)->first()) {

            $arrayPro       = TipoCombustible::orderBy('nombre', 'ASC')->get();
            $arrayEquipo    = Equipo::orderBy('nombre', 'ASC')->get();
            $arrayFondos    = TipoFondos::orderBy('nombre', 'ASC')->get();
            $arrayDistrito  = Distritos::orderBy('nombre', 'ASC')->get();
            $arrayLugar     = LugarLLenado::orderBy('nombre', 'ASC')->get();

            return [
                'success'          => 1,
                'info'             => $info,
                'arrayproducto'    => $arrayPro,
                'arrayequipo'      => $arrayEquipo,
                'arrayfondos'      => $arrayFondos,
                'arraydistrito'    => $arrayDistrito,
                'arraylugarllenado'=> $arrayLugar,
            ];
        } else {
            return ['success' => 2];
        }
    }

    public function actualizarFactura(Request $request)
    {

        Log::info($request->all());

        $regla = [
            'id'          => 'required',
            'numfactura'  => 'required',
            'fecha'       => 'required',
            'producto'    => 'required',
            'equipo'      => 'required',
            'galones'     => 'required',
            'unitario'    => 'required',
            'fondo'       => 'required',
            'distrito'    => 'required',
        ];

        $validar = Validator::make($request->all(), $regla);
        if ($validar->fails()) { return ['success' => 0]; }

        DB::beginTransaction();
        try {
            Facturacion::where('id', $request->id)
                ->update([
                    'id_equipo'          => $request->equipo,
                    'id_tipocombustible' => $request->producto,
                    'numero_factura'     => $request->numfactura,
                    'fecha'              => $request->fecha,
                    'cantidad'           => $request->galones,
                    'unitario'           => $request->unitario,
                    'km'                 => $request->km,
                    'descripcion'        => $request->descripcion,
                    'id_fondos'          => $request->fondo,
                    'id_distrito'        => $request->distrito,
                    'id_lugarllenado'    => $request->lugarllenado,
                ]);

            DB::commit();
            return ['success' => 1];

        } catch (\Throwable $e) {
            Log::info('error: ' . $e);
            DB::rollback();
            return ['success' => 99];
        }
    }


    public function borrarFactura(Request  $request){

        $regla = array(
            'id' => 'required',
        );

        $validar = Validator::make($request->all(), $regla);

        if ($validar->fails()){ return ['success' => 0];}

        if(Facturacion::where('id', $request->id)->first()){

            Facturacion::where('id', $request->id)->delete();

            return ['success' => 1];
        }

        return ['success' => 1];
    }


}
