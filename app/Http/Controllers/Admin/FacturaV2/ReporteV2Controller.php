<?php

namespace App\Http\Controllers\Admin\FacturaV2;

use App\Exports\ReporteEquipoExcel;
use App\Exports\ReporteEquiposFechaExcel;
use App\Exports\ReporteFacturaExcel;
use App\Http\Controllers\Controller;
use App\Models\Contratos;
use App\Models\ContratosDetalle;
use App\Models\Distritos;
use App\Models\Equipo;
use App\Models\Extras;
use App\Models\Factura;
use App\Models\Facturacion;
use App\Models\LugarLLenado;
use App\Models\TipoFondos;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReporteV2Controller extends Controller
{
    public function __construct(){
        $this->middleware('auth');
    }


    public function vistaReporteFechas(){

        $arrayEquipos = Equipo::orderBy('nombre', 'ASC')->get();
        $arrayDistrito = Distritos::orderBy('nombre', 'ASC')->get();
        $arrayFondos = TipoFondos::orderBy('nombre', 'ASC')->get();
        $arrayLugarLLenado = LugarLLenado::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.configuracion.reporte.equipo.vistareporteequipo',
            compact('arrayEquipos', 'arrayDistrito', 'arrayFondos', 'arrayLugarLLenado'));
    }

    public function vistaReporteConsolidado(){

        $arrayEquipos = Equipo::orderBy('nombre', 'ASC')->get();
        $arrayDistrito = Distritos::orderBy('nombre', 'ASC')->get();
        $arrayFondos = TipoFondos::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.configuracion.reporte.equipo.vistareporteequipoconsolidado',
            compact('arrayEquipos', 'arrayDistrito', 'arrayFondos'));
    }

    public function vistaReporteFactura(){
        $arrayDistrito = Distritos::orderBy('nombre', 'ASC')->get();
        $arrayFondos = TipoFondos::orderBy('nombre', 'ASC')->get();
        $arrayLugarLlenado = LugarLLenado::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.configuracion.reporte.factura.vistareportefactura',
        compact('arrayDistrito', 'arrayFondos', 'arrayLugarLlenado'));
    }



    // Datos del Reporte de Equipos (los usan el PDF y el Excel)
    private function datosReporteEquipos($desde, $hasta, $idequipo, $iddistrito, $idfondo, $idlugarllenado)
    {

        $start = Carbon::parse($desde)->startOfDay();
        $end   = Carbon::parse($hasta)->endOfDay();

        $desdeFormat = date("d-m-Y", strtotime($desde));
        $hastaFormat = date("d-m-Y", strtotime($hasta));

        $boolEquipoTodos   = true;
        $boolDistritoTodos = true;
        $boolFondosTodos   = true;
        $boolLugarTodos    = true;

        // Texto Distrito
        $textoDistrito = "Todos los Distritos";
        if ($iddistrito == '0') {
            $boolDistritoTodos = false;
        } else {
            if ($infoDistrito = Distritos::where('id', $iddistrito)->first()) {
                $textoDistrito = "Distrito: " . $infoDistrito->nombre;
            }
        }

        // Texto Fondos
        $textoFondos = "Todos los Fondos";
        if ($idfondo == '0') {
            $boolFondosTodos = false;
        } else {
            if ($infoFondo = TipoFondos::where('id', $idfondo)->first()) {
                $textoFondos = "Fondo: " . $infoFondo->nombre;
            }
        }

        // Texto Lugar de Llenado
        $textoLugar = "Todos los Lugares de Llenado";
        if ($idlugarllenado == '0') {
            $boolLugarTodos = false;
        } else {
            if ($infoLugar = LugarLLenado::where('id', $idlugarllenado)->first()) {
                $textoLugar = "Lugar de Llenado: " . $infoLugar->nombre;
            }
        }

        // Equipo
        if ($idequipo == '0') {
            $boolEquipoTodos = false;
        }

        $arrayFactura = Facturacion::whereBetween('fecha', [$start, $end])
            ->when($boolEquipoTodos, function ($query) use ($idequipo) {
                return $query->where('id_equipo', $idequipo);
            })
            ->when($boolDistritoTodos, function ($query) use ($iddistrito) {
                return $query->where('id_distrito', $iddistrito);
            })
            ->when($boolFondosTodos, function ($query) use ($idfondo) {
                return $query->where('id_fondos', $idfondo);
            })
            ->when($boolLugarTodos, function ($query) use ($idlugarllenado) {
                return $query->where('id_lugarllenado', $idlugarllenado);
            })
            ->orderBy('fecha', 'ASC')
            ->get();

        // Columna Lugar de Llenado: visible solo cuando se elige TODOS
        $mostrarColumnaLugar = !$boolLugarTodos;

        extract($this->calcularFilasReporte($arrayFactura));

        // Texto del equipo cuando se filtra uno solo
        $textoEquipo = '';
        if ($boolEquipoTodos && ($infoEquipo = Equipo::find($idequipo))) {
            $textoEquipo = 'Equipo: ' . $infoEquipo->nombre . ($infoEquipo->placa ? ' (' . $infoEquipo->placa . ')' : '');
        }

        $destacado = $textoEquipo;
        $filtros   = $textoDistrito . ' · ' . $textoFondos . ' · ' . $textoLugar;
        $periodo   = 'Del ' . $desdeFormat . ' al ' . $hastaFormat;

        return compact('arrayFactura', 'resumen', 'totalGalones', 'totalMonto', 'totalFacturas', 'destacado', 'filtros',
            'periodo', 'mostrarColumnaLugar');
    }

    // Completa cada fila (equipo, placa, producto, lugar, monto) y arma el resumen por combustible
    private function calcularFilasReporte($arrayFactura)
    {
        $equipos  = Equipo::whereIn('id', $arrayFactura->pluck('id_equipo')->unique())->get()->keyBy('id');
        $lugares  = LugarLLenado::pluck('nombre', 'id');
        $nombresProducto = [1 => 'DIESEL', 2 => 'REGULAR', 3 => 'ESPECIAL'];

        // Resumen por combustible (en el orden Diesel, Regular, Especial)
        $resumen = [];
        foreach ($nombresProducto as $idp => $np) {
            $resumen[$idp] = ['nombre' => $np, 'facturas' => 0, 'galones' => 0.0, 'monto' => 0.0];
        }
        $totalGalones = 0.0;
        $totalMonto   = 0.0;

        foreach ($arrayFactura as $dato) {
            $monto = round((float) $dato->cantidad * (float) $dato->unitario, 2);
            $totalGalones += (float) $dato->cantidad;
            $totalMonto   += $monto;

            if (isset($resumen[$dato->id_tipocombustible])) {
                $resumen[$dato->id_tipocombustible]['facturas']++;
                $resumen[$dato->id_tipocombustible]['galones'] += (float) $dato->cantidad;
                $resumen[$dato->id_tipocombustible]['monto']   += $monto;
            }

            $equipo = $equipos[$dato->id_equipo] ?? null;
            $dato->equipo   = $equipo->nombre ?? '';
            $dato->placa    = $equipo->placa ?? '';
            $dato->producto = $nombresProducto[$dato->id_tipocombustible] ?? '';
            $dato->lugar    = $lugares[$dato->id_lugarllenado] ?? '';
            $dato->monto    = $monto;
        }

        $totalFacturas = $arrayFactura->count();

        return compact('resumen', 'totalGalones', 'totalMonto', 'totalFacturas');
    }

    // Firmas y gasolinera para los reportes
    private function extrasReporte()
    {
        $infoExtra = Extras::where('id', 1)->first();
        return [
            'gasolinera' => $infoExtra->nombre_gasolinera ?: 'Gasolinera PUMA Metapán',
            'firma1' => $infoExtra->nombre1, 'cargo1' => $infoExtra->nombre2,
            'firma2' => $infoExtra->nombre3, 'cargo2' => $infoExtra->nombre4,
        ];
    }

    public function reporteEquipoFechaExcel($desde, $hasta, $idequipo, $iddistrito, $idfondo, $idlugarllenado)
    {
        @set_time_limit(300);
        $datos = $this->datosReporteEquipos($desde, $hasta, $idequipo, $iddistrito, $idfondo, $idlugarllenado);
        $datos += $this->extrasReporte();

        return Excel::download(new ReporteEquiposFechaExcel($datos),
            'reporte_equipos_' . $desde . '_al_' . $hasta . '.xlsx');
    }

    public function reporteEquipoFechaPDF($desde, $hasta, $idequipo, $iddistrito, $idfondo, $idlugarllenado){
        $datos = $this->datosReporteEquipos($desde, $hasta, $idequipo, $iddistrito, $idfondo, $idlugarllenado);
        $this->pdfReporteCombustible($datos, 'reporte_equipos.pdf');
    }

    // PDF con el diseño común de los reportes de combustible (Equipos y Factura)
    private function pdfReporteCombustible(array $datosReporte, $archivo)
    {
        extract($datosReporte);
        $ex = $this->extrasReporte();
        $logoalcaldia = public_path('images/logoj.jpg');
        $e = function ($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); };
        $n = function ($v, $d) { return number_format((float) $v, $d, '.', ','); };

        @set_time_limit(300);
        $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir(), 'format' => 'LETTER',
            'margin_left' => 12, 'margin_right' => 12, 'margin_top' => 12, 'margin_bottom' => 40]);
        $mpdf->SetTitle('Reporte de combustible');
        $mpdf->showImageErrors = false;

        $css = "
            body { font-family: Arial, sans-serif; color: #111827; font-size: 9pt; }
            .enc td { vertical-align: middle; }
            .marca { color: #104e8c; font-size: 9pt; font-weight: bold; line-height: 1.4; }
            .titulo { font-size: 14pt; font-weight: bold; letter-spacing: .5px; }
            .sub { font-size: 9pt; color: #374151; margin-top: 2px; }
            .periodo { font-size: 9.5pt; margin-top: 4px; }
            table.datos { width: 100%; border-collapse: collapse; }
            table.datos th { background: #343a40; color: #ffffff; font-size: 7.5pt; padding: 4px 3px; border: 0.5px solid #343a40; }
            table.datos td { font-size: 7.5pt; padding: 3px; border-bottom: 0.5px solid #d1d5db; }
            table.datos tr.par td { background: #f3f4f6; }
            table.datos tr.total td { font-weight: bold; font-size: 8.5pt; background: #e5e7eb; border-top: 1px solid #343a40; }
            .c { text-align: center; } .r { text-align: right; white-space: nowrap; }
            .seccion { font-size: 10pt; font-weight: bold; color: #104e8c; margin: 14px 0 5px; }
            table.resumen { border-collapse: collapse; width: 62%; }
            table.resumen th { background: #e5e7eb; font-size: 8pt; padding: 4px 6px; border: 0.5px solid #9ca3af; }
            table.resumen td { font-size: 8.5pt; padding: 4px 6px; border: 0.5px solid #9ca3af; }
            table.resumen tr.total td { font-weight: bold; background: #f3f4f6; }
            .vacio { text-align: center; color: #6b7280; padding: 14px; font-size: 9pt; }
        ";
        $mpdf->WriteHTML($css, \Mpdf\HTMLParserMode::HEADER_CSS);

        // ── ENCABEZADO ─────────────────────────────────────────────────────────────
        $html = "
<table class='enc' width='100%' style='border-collapse:collapse;'>
    <tr>
        <td style='width:30%; padding:6px 8px; border:0.8px solid #000;'>
            <table width='100%'><tr>
                <td style='width:30%;'><img src='{$logoalcaldia}' style='height:42px;'></td>
                <td class='marca' style='white-space:nowrap;'>SANTA ANA NORTE<br>EL SALVADOR</td>
            </tr></table>
        </td>
        <td style='width:70%; padding:7px; text-align:center; border:0.8px solid #000;'>
            <div class='titulo'>REPORTE DE COMBUSTIBLE</div>
            <div class='sub'>" . $e($ex['gasolinera']) . "</div>"
            . ($destacado ? "<div class='sub'><b>" . $e($destacado) . "</b></div>" : "") . "
            <div class='sub'>" . $e($filtros) . "</div>
            <div class='periodo'><b>" . $e($periodo) . "</b></div>
        </td>
    </tr>
</table>
<div style='height:10px;'></div>";

        if (!empty($consolidado)) {
            // ── CONSOLIDADO: una fila por equipo ───────────────────────────────────────
            $html .= "
<table class='datos'>
    <thead>
    <tr>
        <th class='c' style='width:6%;'>#</th>
        <th style='text-align:left;'>Equipo</th>
        <th class='c' style='width:14%;'>Placa</th>
        <th class='r' style='width:12%;'>Facturas</th>
        <th class='r' style='width:16%;'>Galones</th>
        <th class='r' style='width:16%;'>Monto</th>
    </tr>
    </thead>
    <tbody>";
            if (empty($filasEquipos)) {
                $html .= "<tr><td colspan='6' class='vacio'>No hay facturas con estos filtros en el periodo seleccionado.</td></tr>";
            }
            foreach ($filasEquipos as $i => $f) {
                $clase = $i % 2 ? " class='par'" : "";
                $html .= "
    <tr{$clase}>
        <td class='c'>" . ($i + 1) . "</td>
        <td>" . $e($f['equipo']) . "</td>
        <td class='c'>" . $e($f['placa']) . "</td>
        <td class='r'>" . $f['facturas'] . "</td>
        <td class='r'>" . $n($f['galones'], 3) . "</td>
        <td class='r'>$" . $n($f['monto'], 2) . "</td>
    </tr>";
            }
            $html .= "
    <tr class='total'>
        <td colspan='3'>TOTAL (" . count($filasEquipos) . " equipos)</td>
        <td class='r'>" . $totalFacturas . "</td>
        <td></td>
        <td class='r'>$" . $n($totalMonto, 2) . "</td>
    </tr>
    </tbody>
</table>";
        } else {
            // ── DETALLE ────────────────────────────────────────────────────────────────
            $thLugar = $mostrarColumnaLugar ? "<th style='text-align:left;'>Lugar</th>" : "";
            $html .= "
    <table class='datos'>
        <thead>
        <tr>
            <th class='c' style='width:4%;'>#</th>
            <th class='c' style='width:9%;'>Fecha</th>
            <th style='width:15%; text-align:left;'>Equipo</th>
            <th class='c' style='width:8%;'>Placa</th>
            <th class='c' style='width:8%;'># Factura</th>
            <th class='c' style='width:8%;'>Producto</th>
            <th style='text-align:left;'>Descripción</th>
            {$thLugar}
            <th class='r' style='width:8%;'>Galones</th>
            <th class='r' style='width:7%;'>KM</th>
            <th class='r' style='width:7%;'>Precio</th>
            <th class='r' style='width:9%;'>Total</th>
        </tr>
        </thead>
        <tbody>";

            $columnas = $mostrarColumnaLugar ? 12 : 11;
            if ($arrayFactura->isEmpty()) {
                $html .= "<tr><td colspan='{$columnas}' class='vacio'>No hay facturas con estos filtros en el periodo seleccionado.</td></tr>";
            }

            foreach ($arrayFactura as $i => $d) {
                $clase   = $i % 2 ? " class='par'" : "";
                $tdLugar = $mostrarColumnaLugar ? "<td>" . $e($d->lugar) . "</td>" : "";
                $html .= "
        <tr{$clase}>
            <td class='c'>" . ($i + 1) . "</td>
            <td class='c'>" . date('d-m-Y', strtotime($d->fecha)) . "</td>
            <td>" . $e($d->equipo) . "</td>
            <td class='c'>" . $e($d->placa) . "</td>
            <td class='c'>" . $e($d->numero_factura) . "</td>
            <td class='c'>" . $e($d->producto) . "</td>
            <td>" . $e($d->descripcion) . "</td>
            {$tdLugar}
            <td class='r'>" . $n($d->cantidad, 3) . "</td>
            <td class='r'>" . $e($d->km) . "</td>
            <td class='r'>$" . $n($d->unitario, 2) . "</td>
            <td class='r'>$" . $n($d->monto, 2) . "</td>
        </tr>";
            }

            $html .= "
        <tr class='total'>
            <td colspan='" . ($columnas - 1) . "'>TOTAL (" . $totalFacturas . " facturas)</td>
            <td class='r'>$" . $n($totalMonto, 2) . "</td>
        </tr>
        </tbody>
    </table>";
        }

        // ── RESUMEN POR COMBUSTIBLE ────────────────────────────────────────────────
        $html .= "<div class='seccion'>Resumen por tipo de combustible</div>
<table class='resumen'>
    <tr><th style='text-align:left;'>Combustible</th><th class='r'>Facturas</th><th class='r'>Galones</th><th class='r'>Monto</th></tr>";
        foreach ($resumen as $r) {
            $html .= "<tr><td>{$r['nombre']}</td><td class='r'>{$r['facturas']}</td><td class='r'>" . $n($r['galones'], 3)
                . "</td><td class='r'>$" . $n($r['monto'], 2) . "</td></tr>";
        }
        $html .= "<tr class='total'><td>TOTAL</td><td class='r'>" . $totalFacturas . "</td><td></td><td class='r'>$" . $n($totalMonto, 2) . "</td></tr>
</table>";

        // ── FIRMAS Y PIE ───────────────────────────────────────────────────────────
        $footer = "
<table width='100%' style='font-family:Arial,sans-serif; font-size:9pt;'>
    <tr>
        <td width='50%' style='text-align:center; padding:0 20px;'>
            <table width='80%' align='center' style='border-collapse:collapse;'><tr><td style='border-top:0.8px solid #000; height:3px;'></td></tr></table>
            " . $e($ex['firma1']) . "<br><span style='color:#4b5563;'>" . $e($ex['cargo1']) . "</span>
        </td>
        <td width='50%' style='text-align:center; padding:0 20px;'>
            <table width='80%' align='center' style='border-collapse:collapse;'><tr><td style='border-top:0.8px solid #000; height:3px;'></td></tr></table>
            " . $e($ex['firma2']) . "<br><span style='color:#4b5563;'>" . $e($ex['cargo2']) . "</span>
        </td>
    </tr>
    <tr>
        <td style='padding-top:10px; font-size:7pt; color:#6b7280;'>Generado el " . Carbon::now('America/El_Salvador')->format('d-m-Y h:i A') . "</td>
        <td style='padding-top:10px; font-size:7pt; color:#6b7280; text-align:right;'>Página {PAGENO} de {nb}</td>
    </tr>
</table>";

        $mpdf->SetHTMLFooter($footer);
        $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);
        $mpdf->Output($archivo, 'I');
    }



    // Datos del Reporte de Equipos Consolidado: totales por equipo (los usan el PDF y el Excel)
    private function datosReporteConsolidado($desde, $hasta, $idequipo, $iddistrito, $idfondo)
    {
        $textoDistrito = 'Todos los Distritos';
        if ($iddistrito != '0' && ($infoDistrito = Distritos::find($iddistrito))) {
            $textoDistrito = 'Distrito: ' . $infoDistrito->nombre;
        }
        $textoFondos = 'Todos los Fondos';
        if ($idfondo != '0' && ($infoFondo = TipoFondos::find($idfondo))) {
            $textoFondos = 'Fondo: ' . $infoFondo->nombre;
        }

        $arrayFactura = Facturacion::whereBetween('fecha', [Carbon::parse($desde)->startOfDay(), Carbon::parse($hasta)->endOfDay()])
            ->when($idequipo != '0', function ($q) use ($idequipo) { return $q->where('id_equipo', $idequipo); })
            ->when($iddistrito != '0', function ($q) use ($iddistrito) { return $q->where('id_distrito', $iddistrito); })
            ->when($idfondo != '0', function ($q) use ($idfondo) { return $q->where('id_fondos', $idfondo); })
            ->get(['id', 'id_equipo', 'id_tipocombustible', 'cantidad', 'unitario']);

        extract($this->calcularFilasReporte($arrayFactura));

        // Una fila por equipo, ordenadas por nombre (los números en orden natural: 2, 10, 100)
        $filasEquipos = [];
        foreach ($arrayFactura->groupBy('id_equipo') as $lineas) {
            $primera = $lineas->first();
            $filasEquipos[] = [
                'equipo'   => $primera->equipo,
                'placa'    => $primera->placa,
                'facturas' => $lineas->count(),
                'galones'  => $lineas->sum(function ($l) { return (float) $l->cantidad; }),
                'monto'    => $lineas->sum('monto'),
            ];
        }
        usort($filasEquipos, function ($x, $y) { return strnatcasecmp($x['equipo'], $y['equipo']); });

        $consolidado = true;
        $destacado   = 'Consolidado por equipo';
        $filtros     = $textoDistrito . ' · ' . $textoFondos;
        $periodo     = 'Del ' . date('d-m-Y', strtotime($desde)) . ' al ' . date('d-m-Y', strtotime($hasta));
        $mostrarColumnaLugar = false;

        return compact('arrayFactura', 'filasEquipos', 'consolidado', 'resumen', 'totalGalones', 'totalMonto',
            'totalFacturas', 'destacado', 'filtros', 'periodo', 'mostrarColumnaLugar');
    }

    public function reporteEquipoConsolidado($desde, $hasta, $idequipo, $iddistrito, $idfondo)
    {
        $datos = $this->datosReporteConsolidado($desde, $hasta, $idequipo, $iddistrito, $idfondo);
        $this->pdfReporteCombustible($datos, 'reporte_equipos_consolidado.pdf');
    }

    public function reporteEquipoConsolidadoExcel($desde, $hasta, $idequipo, $iddistrito, $idfondo)
    {
        @set_time_limit(300);
        $datos = $this->datosReporteConsolidado($desde, $hasta, $idequipo, $iddistrito, $idfondo);
        $datos += $this->extrasReporte();

        return Excel::download(new ReporteEquiposFechaExcel($datos),
            'reporte_equipos_consolidado_' . $desde . '_al_' . $hasta . '.xlsx');
    }


    // Datos del Reporte por Factura (los usan el PDF y el Excel)
    private function datosReporteFactura($numfactura, $iddistrito, $idfondo, $anio, $idlugarllenado)
    {


        $boolDistritoTodos    = true;
        $boolFondosTodos      = true;
        $boolLugarTodos       = true;

        // Texto Distrito
        $textoDistrito = "Todos los Distritos";
        if ($iddistrito == '0') {
            $boolDistritoTodos = false;
        } else {
            if ($infoDistrito = Distritos::where('id', $iddistrito)->first()) {
                $textoDistrito = "Distrito de: " . $infoDistrito->nombre;
            }
        }

        // Texto Fondos
        $textoFondos = "Todos los Fondos";
        if ($idfondo == '0') {
            $boolFondosTodos = false;
        } else {
            if ($infoFondo = TipoFondos::where('id', $idfondo)->first()) {
                $textoFondos = "Tipo Fondo: " . $infoFondo->nombre;
            }
        }

        // Texto Lugar de Llenado
        $textoLugar = "Todos los Lugares de Llenado";
        if ($idlugarllenado == '0') {
            $boolLugarTodos = false;
        } else {
            if ($infoLugar = LugarLLenado::where('id', $idlugarllenado)->first()) {
                $textoLugar = "Lugar de Llenado: " . $infoLugar->nombre;
            }
        }

        // Año
        $anioMap = [
            1 => 2025,
            2 => 2026,
            3 => 2027,
        ];
        $anioFiltro = $anioMap[$anio] ?? null;

        $arrayFactura = Facturacion::where('numero_factura', $numfactura)
            ->when($boolDistritoTodos, function ($query) use ($iddistrito) {
                return $query->where('id_distrito', $iddistrito);
            })
            ->when($boolFondosTodos, function ($query) use ($idfondo) {
                return $query->where('id_fondos', $idfondo);
            })
            ->when($boolLugarTodos, function ($query) use ($idlugarllenado) {
                return $query->where('id_lugarllenado', $idlugarllenado);
            })
            ->when($anioFiltro, function ($query) use ($anioFiltro) {
                return $query->whereYear('fecha', $anioFiltro);
            })
            ->orderBy('fecha', 'ASC')->orderBy('id', 'ASC')
            ->get();

        extract($this->calcularFilasReporte($arrayFactura));

        $destacado = 'Factura N° ' . $numfactura;
        $filtros   = $textoDistrito . ' · ' . $textoFondos . ' · ' . $textoLugar;
        $periodo   = $anioFiltro ? 'Año ' . $anioFiltro : 'Todos los años';
        $mostrarColumnaLugar = !$boolLugarTodos;

        return compact('arrayFactura', 'resumen', 'totalGalones', 'totalMonto', 'totalFacturas', 'destacado', 'filtros',
            'periodo', 'mostrarColumnaLugar');
    }

    public function reporteFacturaPDF($numfactura, $iddistrito, $idfondo, $anio, $idlugarllenado)
    {
        $datos = $this->datosReporteFactura($numfactura, $iddistrito, $idfondo, $anio, $idlugarllenado);
        $this->pdfReporteCombustible($datos, 'reporte_factura_' . $numfactura . '.pdf');
    }

    public function reporteFacturaExcel($numfactura, $iddistrito, $idfondo, $anio, $idlugarllenado)
    {
        $datos = $this->datosReporteFactura($numfactura, $iddistrito, $idfondo, $anio, $idlugarllenado);
        $datos += $this->extrasReporte();

        return Excel::download(new ReporteEquiposFechaExcel($datos),
            'reporte_factura_' . preg_replace('/[^A-Za-z0-9_-]/', '', $numfactura) . '.xlsx');
    }

    public function vistaReporteContrato()
    {
        $arrayContrato = Contratos::orderBy('proceso_ref', 'ASC')->get();


        $arrayDistrito = Distritos::orderBy('nombre', 'ASC')
            ->whereNotIn('id', [5]) // NO MOSTRAR SANTA ANA NORTE
            ->get();

        return view('backend.admin.configuracion.reporte.contrato.vistareportecontrato', compact(
            'arrayContrato', 'arrayDistrito'));
    }


    public function reporteContratoDistrito($desde, $hasta, $idcontrato, $iddistrito)
    {
        $hayRegistro = false;
        if(ContratosDetalle::where('id_contratos', $idcontrato)->where('id_distrito', $iddistrito)->first()){
            $hayRegistro = true;
        }

        $infoExtra = Extras::where('id', 1)->first();
        if($infoExtra->reporte == 1){
            $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir(), 'format' => 'LETTER']);
        }else{
            $mpdf = new \Mpdf\Mpdf(['format' => 'LETTER', ]);
        }
        // mostrar errores
        $mpdf->showImageErrors = false;

        $logoalcaldia = 'images/gobiernologo.jpg';
        $logosantaana = 'images/logo.png';
        $mpdf->SetTitle('Contrato');

        $tabla = "
        <table style='width: 100%; border-collapse: collapse;'>
            <tr>
                <!-- Logo izquierdo -->
                <td style='width: 15%; text-align: left;'>
                    <img src='$logosantaana' alt='Santa Ana Norte' style='max-width: 100px; height: auto;'>
                </td>
                <!-- Texto centrado -->
                <td style='width: 60%; text-align: center;'>
                    <h1 style='font-size: 16px; margin: 0; color: #003366; text-transform: uppercase;'>ALCALDÍA MUNICIPAL DE SANTA ANA NORTE</h1>
                </td>
                <!-- Logo derecho -->
                <td style='width: 10%; text-align: right;'>
                    <img src='$logoalcaldia' alt='Gobierno de El Salvador' style='max-width: 60px; height: auto;'>
                </td>
            </tr>
        </table>
        <hr style='border: none; border-top: 2px solid #003366; margin: 0;'>
        ";


        $tabla .= "
                <div style='text-align: center; margin-top: 20px;'>
                    <p style='font-size: 16px; margin: 0; color: #000;'>ACTA DE ENTREGA PARCIAL</p>
                </div>
                <div style='text-align: center; margin-top: 10px;'>
                </div><br>
              ";

        if($hayRegistro){

            $infoContrato = Contratos::where('id', $idcontrato)->first();
            $infoDistrito = Distritos::where('id', $iddistrito)->first();
            setlocale(LC_TIME, 'es_ES.UTF-8'); // Configurar el idioma a español
            Carbon::setLocale('es'); // Para asegurarnos en Laravel

            $fechaInicio = Carbon::createFromFormat('Y-m-d', $desde);
            $fechaFin = Carbon::createFromFormat('Y-m-d', $hasta);

            $textoFecha = strtoupper($fechaInicio->translatedFormat('j F')) . ' AL ' . strtoupper($fechaFin->translatedFormat('j \\D\\E F Y'));


            $tabla .= "
                <div style='text-align: left; margin-top: 0px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>METODO DE CONTRATACIÓN:</strong> LICITACIÓN COMPETITIVA DE BIENES</p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>PROCESO REF. N°:</strong> $infoContrato->proceso_ref</p>
                 <br>
                     <div style='text-align: left; margin-top: 10px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>NOMBRE DEL PROCESO:</strong> COMPRA DE COMBUSTIBLE PARA
                 LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE.</p>
                 </div>
                 ";


            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>REUNIDOS EN LAS INSTALACIONES DEL <strong>DISTRITO DE METAPAN DE LA
                 ALCALDIA MUNICIPAL DE SANTA ANA NORTE DURANTE LA SEMANA DEL</strong> $textoFecha CON EL PROPÓSITO DE HACER ENTREGA
                 FORMAL DE COMBUSTIBLE</p>";

            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>DE FORMA PARCIAL SE RECIBE LO SIGUIENTE: DISTRITO $infoDistrito->nombre</p>
                 ";


            //** TABLA */

            // TOMAR LOS REGISTROS EQUIVALENTES A LA FECHA
            $inicioC = Carbon::parse($infoContrato->fecha_desde)->startOfDay(); // fecha inicio contrato
            $finC = Carbon::parse($infoContrato->fecha_hasta)->endOfDay(); // fecha fin contrato

            $fechaDesde = Carbon::parse($desde)->startOfDay(); // fecha inicio de acta
            $fechaHasta = Carbon::parse($hasta)->endOfDay(); // fecha fin de acta

            $registrosTotalContrato = Facturacion::where('id_distrito', $iddistrito)
            ->whereBetween('fecha', [$inicioC, $finC])->get();


            $registroFecha = Facturacion::where('id_distrito', $iddistrito)
                ->whereBetween('fecha', [$inicioC, $finC])
                ->whereBetween('fecha', [$fechaDesde, $fechaHasta]) // Filtra directamente en la BD
                ->get();

            // Registro desde inicio contrato hasta fin de acta
            $registroInicioCHastaFActa = Facturacion::where('id_distrito', $iddistrito)
            ->whereBetween('fecha', [$inicioC, $fechaHasta])
                ->get();

            $sumaDiesel = 0;
            $sumaRegular = 0;
            $sumaEspecial = 0;
            // Sumar galonaje
            foreach ($registroInicioCHastaFActa as $item){
                if($item->id_tipocombustible == 1){ // DIESEL
                    $sumaDiesel += $item->cantidad;
                }
                else if($item->id_tipocombustible == 2){ // REGULAR
                    $sumaRegular += $item->cantidad;
                }
                else if($item->id_tipocombustible == 3){ // ESPECIAL
                    $sumaEspecial += $item->cantidad;
                }
            }

            $totalGalonDiesel = 0;
            $totalDineroDiesel = 0;

            $totalGalonRegular = 0;
            $totalDineroRegular = 0;

            $totalGalonEspecial = 0;
            $totalDineroEspecial = 0;


            foreach ($registroFecha as $item) {

                $multi = $item->cantidad * $item->unitario;
                $formateado = number_format((float) $multi , 2, '.', ',');
                $newnum = (float) str_replace([',', ' '], '', $formateado);


                if($item->id_tipocombustible == 1){ // DIESEL
                    $totalGalonDiesel += $item->cantidad;
                    $totalDineroDiesel += $newnum;
                }
                else if($item->id_tipocombustible == 2){ // REGULAR
                    $totalGalonRegular += $item->cantidad;
                    $totalDineroRegular += $newnum;
                }
                else if($item->id_tipocombustible == 3){ // ESPECIAL
                    $totalGalonEspecial += $item->cantidad;
                    $totalDineroEspecial += $newnum;
                }
            }

            $totalMontoDinero = ($totalDineroDiesel + $totalDineroRegular + $totalDineroEspecial);

            // SACAR RESTANTES

            $totalContratoDiesel = 0;
            $totalContratoRegular = 0;
            $totalContratoEspecial = 0;
            $arrayContratoDetalle = ContratosDetalle::where('id_contratos', $idcontrato)
                ->where('id_distrito', $iddistrito)->get();

            foreach ($arrayContratoDetalle as $item){
                if($item->id_combustible == 1){ // DIESEL
                    $totalContratoDiesel = $item->cantidad;
                }
                else if($item->id_combustible == 2){ // REGULAR
                    $totalContratoRegular = $item->cantidad;
                }
                else if($item->id_combustible == 3){ // ESPECIAL
                    $totalContratoEspecial = $item->cantidad;
                }
            }


            // CONTRATO DIESEL (210,000) - ENTREGADO FECHA DESDE AL HASTA (2706.402)
            $totalRestanteDiesel = $totalContratoDiesel - $sumaDiesel;
            $totalRestanteRegular = $totalContratoRegular - $sumaRegular;
            $totalRestanteEspecial = $totalContratoEspecial - $sumaEspecial;


            // CONVERTIR EN TEXTO
            $totalDineroDiesel = number_format($totalDineroDiesel, 2, '.', ',');
            $totalDineroRegular = number_format($totalDineroRegular, 2, '.', ',');
            $totalDineroEspecial = number_format((float)$totalDineroEspecial, 2, '.', ',');
            $totalMontoDinero = number_format($totalMontoDinero, 2, '.', ',');


            $totalGalonDiesel = number_format($totalGalonDiesel, 3, '.', ',');
            $totalGalonRegular = number_format($totalGalonRegular, 3, '.', ',');
            $totalGalonEspecial = number_format($totalGalonEspecial, 3, '.', ',');


            $totalRestanteDiesel = number_format($totalRestanteDiesel, 3, '.', ',');
            $totalRestanteRegular = number_format($totalRestanteRegular, 3, '.', ',');
            $totalRestanteEspecial = number_format($totalRestanteEspecial, 3, '.', ',');


            $tabla .= "<table width='100%' id='tablaFor' style='margin-top: 20px'>
                <tbody>";

            $tabla .= "<tr>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>GALONES DIESEL</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO DINERO</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>GALONES REGULAR</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO DINERO</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>GALONES ESPECIAL</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO DINERO</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO TOTAL DINERO</td>
                </tr>";


                $tabla .= "<tr>
                        <td style='font-size: 12px'>$totalGalonDiesel</td>
                        <td style='font-size: 12px'>$$totalDineroDiesel</td>
                        <td style='font-size: 12px'>$totalGalonRegular</td>
                        <td style='font-size: 12px'>$$totalDineroRegular</td>
                        <td style='font-size: 12px'>$totalGalonEspecial</td>
                        <td style='font-size: 12px'>$$totalDineroEspecial</td>
                        <td style='font-size: 12px'>$$totalMontoDinero</td>
                    </tr>";


            $tabla .= "</tbody></table>";


            $tabla .= "
                <div style='text-align: left; margin-top: 10px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>RESTANTE GALONES</strong></p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>DIESEL:</strong> $totalRestanteDiesel</p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>REGULAR:</strong> $totalRestanteRegular</p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>ESPECIAL:</strong> $totalRestanteEspecial</p>
                 ";







            $infoExtra = Extras::where('id', 1)->first();

            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>CON BASE A LO SOLICITADO; PRESENTE EL SEÑOR: <strong>$infoContrato->proveedor</strong>
                 POR PARTE DEL PROVEEDOR Y <strong>$infoExtra->nombre3</strong> EN CALIDAD DE ADMINISTRADOR DE CONTRATOS.</p>
                 ";

            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>CABE MENCIONAR QUE DICHOS BIENES CUMPLEN CON LAS
                 ESPECIFICACIONES PREVIAMENTE DEFINIDAS EN EL CONTRATO.</p>
                 ";

            $tabla .= "
                <div style='text-align: left; margin-top: 10px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>Y NO HABIENDO MÁS QUE HACER CONSTAR, FIRMAMOS Y RATIFICAMOS LA PRESENTE ACTA.</p>
                 ";



            $tabla .= "
            <table style='width: 100%; margin-top: 20px; font-family: \"Times New Roman\", Times, serif; font-size: 14px; color: #000;'>
                <!-- Fila para los títulos -->
                <tr>
                    <td style='width: 50%; text-align: left; padding-bottom: 40px;'>
                        <p style='margin: 0; font-weight: normal; font-size: 16px;  margin-left: 15px'>ENTREGA:</p>
                    </td>
                    <td style='width: 50%; text-align: right; padding-bottom: 40px;'>
                        <p style='margin: 0; font-weight: normal; font-size: 16px; margin-right: 30px'>RECIBE:</p>
                    </td>
                </tr>
                <!-- Fila para los contenidos -->
                <tr>
                    <td style='width: 50%; text-align: center; padding: 20px;'>
                        <p style='margin: 10px 0;'>f.____________________________</p>
                        <p style='margin: 10px 0;'></p>
                        <p style='margin: 10px 0;'>PROVEEDOR</p>
                        <p style='margin: 10px 0;'></p>
                    </td>
                    <td style='width: 50%; text-align: center; padding: 20px;'>
                        <p style='margin: 10px 0;'>f.____________________________</p>
                        <p style='margin: 10px 0;'></p>
                        <p style='margin: 10px 0;'>ADMINISTRADOR DE CONTRATO</p>
                        <p style='margin: 10px 0;'></p>
                    </td>
                </tr>
            </table>
            ";
        } // end-hayregistros




        $stylesheet = file_get_contents('css/csscontrato.css');
        $mpdf->WriteHTML($stylesheet,1);

        //$mpdf->setFooter("Página: " . '{PAGENO}' . "/" . '{nb}');
        $mpdf->WriteHTML($tabla,2);
        $mpdf->Output();
    }






    //***** TODOS LOS DISTRITOS ***********************************

    public function reporteContratoDistritoTodos($desde, $hasta, $idcontrato)
    {
        $infoExtra = Extras::where('id', 1)->first();
        if($infoExtra->reporte == 1){
            $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir(), 'format' => 'LETTER']);
        }else{
            $mpdf = new \Mpdf\Mpdf(['format' => 'LETTER', ]);
        }


        $arrayDistritos = Distritos::orderBy('nombre', 'ASC')->get();
        $pilaIdDistritos = array();

        foreach ($arrayDistritos as $fila) {
            // GUARDAR ID DE CADA ENTRADA DETALLE
            array_push($pilaIdDistritos, $fila->id);
        }


        $nombresDistritos = "";
        foreach ($arrayDistritos as $item) {
            $nombresDistritos .= "DISTRITO " . $item->nombre . ', ';
        }

        // mostrar errores
        $mpdf->showImageErrors = false;

        $logoalcaldia = 'images/gobiernologo.jpg';
        $logosantaana = 'images/logo.png';
        $mpdf->SetTitle('Contrato');




        $tabla = "
        <table style='width: 100%; border-collapse: collapse;'>
            <tr>
                <!-- Logo izquierdo -->
                <td style='width: 15%; text-align: left;'>
                    <img src='$logosantaana' alt='Santa Ana Norte' style='max-width: 100px; height: auto;'>
                </td>
                <!-- Texto centrado -->
                <td style='width: 60%; text-align: center;'>
                    <h1 style='font-size: 16px; margin: 0; color: #003366; text-transform: uppercase;'>ALCALDÍA MUNICIPAL DE SANTA ANA NORTE</h1>
                </td>
                <!-- Logo derecho -->
                <td style='width: 10%; text-align: right;'>
                    <img src='$logoalcaldia' alt='Gobierno de El Salvador' style='max-width: 60px; height: auto;'>
                </td>
            </tr>
        </table>
        <hr style='border: none; border-top: 2px solid #003366; margin: 0;'>
        ";


        $tabla .= "
                <div style='text-align: center; margin-top: 20px;'>
                    <p style='font-size: 16px; margin: 0; color: #000;'>ACTA DE ENTREGA PARCIAL</p>
                </div>
                <div style='text-align: center; margin-top: 10px;'>
                </div><br>
              ";



            $infoContrato = Contratos::where('id', $idcontrato)->first();
            setlocale(LC_TIME, 'es_ES.UTF-8'); // Configurar el idioma a español
            Carbon::setLocale('es'); // Para asegurarnos en Laravel

            $fechaInicio = Carbon::createFromFormat('Y-m-d', $desde);
            $fechaFin = Carbon::createFromFormat('Y-m-d', $hasta);

            $textoFecha = strtoupper($fechaInicio->translatedFormat('j F')) . ' AL ' . strtoupper($fechaFin->translatedFormat('j \\D\\E F Y'));


            $tabla .= "
                <div style='text-align: left; margin-top: 0px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>METODO DE CONTRATACIÓN:</strong> LICITACIÓN COMPETITIVA DE BIENES</p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>PROCESO REF. N°:</strong> $infoContrato->proceso_ref</p>
                 <br>
                     <div style='text-align: left; margin-top: 10px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>NOMBRE DEL PROCESO:</strong> COMPRA DE COMBUSTIBLE PARA
                 LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE.</p>
                 </div>
                 ";


            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>REUNIDOS EN LAS INSTALACIONES DEL <strong>DISTRITO DE METAPAN DE LA
                 ALCALDIA MUNICIPAL DE SANTA ANA NORTE DURANTE LA SEMANA DEL</strong> $textoFecha CON EL PROPÓSITO DE HACER ENTREGA
                 FORMAL DE COMBUSTIBLE</p>";

            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>DE FORMA PARCIAL SE RECIBE LO SIGUIENTE: $nombresDistritos</p>
                 ";


            //** TABLA */

            // TOMAR LOS REGISTROS EQUIVALENTES A LA FECHA
            $inicioC = Carbon::parse($infoContrato->fecha_desde)->startOfDay(); // fecha inicio contrato
            $finC = Carbon::parse($infoContrato->fecha_hasta)->endOfDay(); // fecha fin contrato

            $fechaDesde = Carbon::parse($desde)->startOfDay(); // fecha inicio de acta
            $fechaHasta = Carbon::parse($hasta)->endOfDay(); // fecha fin de acta






           $registrosTotalContrato = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
                ->whereBetween('fecha', [$inicioC, $finC])->get();




            $registroFecha = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
                ->whereBetween('fecha', [$inicioC, $finC])
                ->whereBetween('fecha', [$fechaDesde, $fechaHasta]) // Filtra directamente en la BD
                ->get();




            // Registro desde inicio contrato hasta fin de acta
            $registroInicioCHastaFActa = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
                ->whereBetween('fecha', [$inicioC, $fechaHasta])
                ->get();



            $sumaDiesel = 0;
            $sumaRegular = 0;
            $sumaEspecial = 0;
            // Sumar galonaje
            foreach ($registroInicioCHastaFActa as $item){
                if($item->id_tipocombustible == 1){ // DIESEL
                    $sumaDiesel += $item->cantidad;
                }
                else if($item->id_tipocombustible == 2){ // REGULAR
                    $sumaRegular += $item->cantidad;
                }
                else if($item->id_tipocombustible == 3){ // ESPECIAL
                    $sumaEspecial += $item->cantidad;
                }
            }

            $totalGalonDiesel = 0;
            $totalDineroDiesel = 0;

            $totalGalonRegular = 0;
            $totalDineroRegular = 0;

            $totalGalonEspecial = 0;
            $totalDineroEspecial = 0;


            foreach ($registroFecha as $item) {

                $multi = $item->cantidad * $item->unitario;
                $formateado = number_format((float) $multi , 2, '.', ',');
                $newnum = (float) str_replace([',', ' '], '', $formateado);


                if($item->id_tipocombustible == 1){ // DIESEL
                    $totalGalonDiesel += $item->cantidad;
                    $totalDineroDiesel += $newnum;
                }
                else if($item->id_tipocombustible == 2){ // REGULAR
                    $totalGalonRegular += $item->cantidad;
                    $totalDineroRegular += $newnum;
                }
                else if($item->id_tipocombustible == 3){ // ESPECIAL
                    $totalGalonEspecial += $item->cantidad;
                    $totalDineroEspecial += $newnum;
                }
            }



            $totalMontoDinero = ($totalDineroDiesel + $totalDineroRegular + $totalDineroEspecial);



            // SACAR RESTANTES

            $totalContratoDiesel = 0;
            $totalContratoRegular = 0;
            $totalContratoEspecial = 0;
            $arrayContratoDetalle = ContratosDetalle::where('id_contratos', $idcontrato)
                ->whereIn('id_distrito', $pilaIdDistritos)->get();

            foreach ($arrayContratoDetalle as $item){
                if($item->id_combustible == 1){ // DIESEL
                    $totalContratoDiesel += $item->cantidad;
                }
                else if($item->id_combustible == 2){ // REGULAR
                    $totalContratoRegular += $item->cantidad;
                }
                else if($item->id_combustible == 3){ // ESPECIAL
                    $totalContratoEspecial += $item->cantidad;
                }
            }


            // CONTRATO DIESEL (210,000) - ENTREGADO FECHA DESDE AL HASTA (2706.402)
            $totalRestanteDiesel = $totalContratoDiesel - $sumaDiesel;
            $totalRestanteRegular = $totalContratoRegular - $sumaRegular;
            $totalRestanteEspecial = $totalContratoEspecial - $sumaEspecial;


            // CONVERTIR EN TEXTO
            $totalDineroDiesel = number_format($totalDineroDiesel, 2, '.', ',');
            $totalDineroRegular = number_format($totalDineroRegular, 2, '.', ',');
            $totalDineroEspecial = number_format((float)$totalDineroEspecial, 2, '.', ',');
            $totalMontoDinero = number_format($totalMontoDinero, 2, '.', ',');


            $totalGalonDiesel = number_format($totalGalonDiesel, 3, '.', ',');
            $totalGalonRegular = number_format($totalGalonRegular, 3, '.', ',');
            $totalGalonEspecial = number_format($totalGalonEspecial, 3, '.', ',');


            $totalRestanteDiesel = number_format($totalRestanteDiesel, 3, '.', ',');
            $totalRestanteRegular = number_format($totalRestanteRegular, 3, '.', ',');
            $totalRestanteEspecial = number_format($totalRestanteEspecial, 3, '.', ',');


            $tabla .= "<table width='100%' id='tablaFor' style='margin-top: 20px'>
                <tbody>";

            $tabla .= "<tr>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>GALONES DIESEL</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO DINERO</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>GALONES REGULAR</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO DINERO</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>GALONES ESPECIAL</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO DINERO</td>
                    <td width='8%' style='font-weight: normal; font-size: 12px'>MONTO TOTAL DINERO</td>
                </tr>";


            $tabla .= "<tr>
                        <td style='font-size: 12px'>$totalGalonDiesel</td>
                        <td style='font-size: 12px'>$$totalDineroDiesel</td>
                        <td style='font-size: 12px'>$totalGalonRegular</td>
                        <td style='font-size: 12px'>$$totalDineroRegular</td>
                        <td style='font-size: 12px'>$totalGalonEspecial</td>
                        <td style='font-size: 12px'>$$totalDineroEspecial</td>
                        <td style='font-size: 12px'>$$totalMontoDinero</td>
                    </tr>";


            $tabla .= "</tbody></table>";


            $tabla .= "
                <div style='text-align: left; margin-top: 10px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>RESTANTE GALONES</strong></p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>DIESEL:</strong> $totalRestanteDiesel</p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>REGULAR:</strong> $totalRestanteRegular</p>
                 <p style='font-size: 15px; margin: 0; color: #000;'><strong>ESPECIAL:</strong> $totalRestanteEspecial</p>
                 ";









            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>CON BASE A LO SOLICITADO; PRESENTE EL SEÑOR: <strong>$infoContrato->proveedor</strong>
                 POR PARTE DEL PROVEEDOR Y <strong>$infoExtra->nombre3</strong> EN CALIDAD DE ADMINISTRADOR DE CONTRATOS.</p>
                 ";

            $tabla .= "
                <div style='text-align: left; margin-top: 25px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>CABE MENCIONAR QUE DICHOS BIENES CUMPLEN CON LAS
                 ESPECIFICACIONES PREVIAMENTE DEFINIDAS EN EL CONTRATO.</p>
                 ";

            $tabla .= "
                <div style='text-align: left; margin-top: 10px;'>
                 <p style='font-size: 15px; margin: 0; color: #000;'>Y NO HABIENDO MÁS QUE HACER CONSTAR, FIRMAMOS Y RATIFICAMOS LA PRESENTE ACTA.</p>
                 ";



            $tabla .= "
            <table style='width: 100%; margin-top: 20px; font-family: \"Times New Roman\", Times, serif; font-size: 14px; color: #000;'>
                <!-- Fila para los títulos -->
                <tr>
                    <td style='width: 50%; text-align: left; padding-bottom: 40px;'>
                        <p style='margin: 0; font-weight: normal; font-size: 16px;  margin-left: 15px'>ENTREGA:</p>
                    </td>
                    <td style='width: 50%; text-align: right; padding-bottom: 40px;'>
                        <p style='margin: 0; font-weight: normal; font-size: 16px; margin-right: 30px'>RECIBE:</p>
                    </td>
                </tr>
                <!-- Fila para los contenidos -->
                <tr>
                    <td style='width: 50%; text-align: center; padding: 20px;'>
                        <p style='margin: 10px 0;'>f.____________________________</p>
                        <p style='margin: 10px 0;'></p>
                        <p style='margin: 10px 0;'>PROVEEDOR</p>
                        <p style='margin: 10px 0;'></p>
                    </td>
                    <td style='width: 50%; text-align: center; padding: 20px;'>
                        <p style='margin: 10px 0;'>f.____________________________</p>
                        <p style='margin: 10px 0;'></p>
                        <p style='margin: 10px 0;'>ADMINISTRADOR DE CONTRATO</p>
                        <p style='margin: 10px 0;'></p>
                    </td>
                </tr>
            </table>
            ";





        $stylesheet = file_get_contents('css/csscontrato.css');
        $mpdf->WriteHTML($stylesheet,1);

        //$mpdf->setFooter("Página: " . '{PAGENO}' . "/" . '{nb}');
        $mpdf->WriteHTML($tabla,2);
        $mpdf->Output();
    }




    //************************************************************************************************


    public function reporteContratoDistritoSantaAnaNorte($desde, $hasta, $idcontrato, $iddistrito)
    {
        /* ==== MPDF ==== */
        $infoExtra = Extras::find(1);
        $mpdfOpts  = ['format' => 'LETTER'];
        if ($infoExtra && (int)$infoExtra->reporte === 1) {
            $mpdfOpts['tempDir'] = sys_get_temp_dir();
        }
        $mpdf = new \Mpdf\Mpdf($mpdfOpts);
        $mpdf->showImageErrors = false;
        $mpdf->SetTitle('Acta Parcial Distrito');

        /* ==== DATOS BASE ==== */
        $infoContrato = Contratos::findOrFail($idcontrato);
        $infoDistrito = Distritos::findOrFail($iddistrito);

        setlocale(LC_TIME, 'es_ES.UTF-8');
        Carbon::setLocale('es');

        $fechaDesde     = Carbon::parse($desde)->startOfDay();
        $fechaHasta     = Carbon::parse($hasta)->endOfDay();
        $inicioContrato = Carbon::parse($infoContrato->fecha_desde)->startOfDay();
        $finContrato    = Carbon::parse($infoContrato->fecha_hasta)->endOfDay();

        $rangoIni = $inicioContrato->greaterThan($fechaDesde) ? $inicioContrato : $fechaDesde;
        $rangoFin = $finContrato->lessThan($fechaHasta) ? $finContrato : $fechaHasta;

        //$textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
        //    strtoupper($rangoFin->translatedFormat('j \\D\\E F Y'));


        $textoFechaHora = Carbon::now('America/El_Salvador')
            ->translatedFormat('j \\d\\e F Y h:i A');

        $textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
            strtoupper($rangoFin->translatedFormat('j \\D\\E F Y')) .
            ' - Generado el: '. $textoFechaHora;


        $vigenciaDesde   = date("d-m-Y", strtotime($infoContrato->fecha_desde));
        $vigenciaHasta   = date("d-m-Y", strtotime($infoContrato->fecha_hasta));
        $numeroRecepcion = 'R-' . now()->format('dmy');
        $logoalcaldia    = 'images/gobiernologo.jpg';





        $fechaInicioUsr = Carbon::parse($desde)->startOfDay();
        $fechaFinUsr    = Carbon::parse($hasta)->endOfDay();

        /** Intersección de rangos (contrato ∩ usuario) */
        $fechaInicio = $inicioContrato->greaterThan($fechaInicioUsr) ? $inicioContrato : $fechaInicioUsr;
        $fechaFin    = $finContrato->lessThan($fechaFinUsr) ? $finContrato : $fechaFinUsr;








        /* ==== ENCABEZADO ==== */
        $tabla = "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif;'>
        <tr>
            <td style='width:25%; border:0.8px solid #000; padding:6px 8px;'>
                <table width='100%'>
                    <tr>
                        <td style='width:30%; text-align:left;'>
                            <img src='{$logoalcaldia}' style='height:38px'>
                        </td>
                        <td style='width:70%; text-align:left; color:#104e8c; font-size:13px; font-weight:bold; line-height:1.3;'>
                            SANTA ANA NORTE<br>EL SALVADOR
                        </td>
                    </tr>
                </table>
            </td>
            <td style='width:50%; border-top:0.8px solid #000; border-bottom:0.8px solid #000; padding:6px 8px; text-align:center; font-size:15px; font-weight:bold;'>
                ACTA DE RECEPCIÓN PARCIAL<br>
                <span style='font-size:13px; font-weight:normal;'>(bienes, servicios o consultorías)</span>
            </td>
            <td style='width:25%; border:0.8px solid #000; padding:0; vertical-align:top;'>
                <table width='100%' style='font-size:10px;'>
                    <tr>
                        <td width='40%' style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Código:</strong></td>
                        <td width='60%' style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>UNCP-002-ACTA</td>
                    </tr>
                    <tr>
                        <td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Versión:</strong></td>
                        <td style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>000</td>
                    </tr>
                    <tr>
                        <td style='border-right:0.8px solid #000; padding:4px 6px;'><strong>Fecha de vigencia:</strong></td>
                        <td style='padding:4px 6px; text-align:center;'>19/02/2026</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <br>";



        /* ==== SECCIÓN 1 ==== */
        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:14px;'>
        <tr>
            <td style='padding:8px 4px;'>
                <strong>1. &nbsp;<u>INFORMACIÓN GENERAL DE LA CONTRATACIÓN:</u></strong>
            </td>
        </tr>
        <tr>
            <td style='padding:6px 4px;'>
                Lugar, fecha y hora: ALCALDÍA MUNICIPAL DE SANTA ANA NORTE (DISTRITO {$infoDistrito->nombre}) $textoFecha
            </td>
        </tr>
         <tr>
            <td style='padding:6px 4px;'>
                Referencia y nombre del Proceso de Contratación: {$infoContrato->proceso_ref} COMPRA DE COMBUSTIBLE PARA LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE
            </td>
        </tr>


            <tr>
                <td style='padding:6px 4px;'>
                    Número de contrato u orden de compra: N/A
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Método de Contratación: LICITACIÓN COMPETITIVA DE BIENES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Lugar de ejecución o de entrega: INSTALACIONES DE LA ALCALDIA MUNICIPAL DE SANTA ANA NORTE
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Nombre del contratista o consultor: GICO, S.A. DE C.V.
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Vigencia de la contratación: DOCE MESES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Fecha de orden de inicio: $vigenciaDesde
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Número de recepción: N/A
                </td>
            </tr>
    </table>
    <br>";

        /* ==== SECCIÓN 2 ==== */
        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
        <tr>
            <td style='padding:8px 4px;'>
                <strong>2. &nbsp;<u>DESCRIPCIÓN DE LA RECEPCIÓN</u></strong>
            </td>
        </tr>
        <tr>
            <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                El Administrador de este Contrato $infoExtra->nombre3, habiendo realizado las verificaciones respectivas establecidas en el contrato
                respectivo y demás documentos contractuales, hacen constar que el contratista hace la entrega requerida según los documentos contractuales, por lo que
                realizan la recepción parcial de conformidad a lo regulado en los Arts. 162 literal d), 82 literal e), todos de la LCP y art. 63 del RLCP, la cual
                será anexada al informe de avance de la ejecución contractual.
            </td>
        </tr>
        <tr>
            <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                Se hace constar que los bienes cumplen con las condiciones y especificaciones técnicas descritas en el Documento de Solicitud y demás instrumentos de la
                contratación, los cuales se detallan a continuación los bienes, por lo que se reciben a confirmidad.
            </td>
        </tr>
    </table>
    <br>";





        /** ==== QUERIES OPTIMIZADAS ==== */
        /* Totales del PERIODO (intersección) */
        $totPeriodo = Facturacion::where('id_distrito', $iddistrito)
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->selectRaw("
        SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END)            AS gal_diesel,
        SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END)            AS gal_regular,
        SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END)            AS gal_especial,
        SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad * unitario ELSE 0 END) AS dinero_diesel,
        SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad * unitario ELSE 0 END) AS dinero_regular,
        SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad * unitario ELSE 0 END) AS dinero_especial
    ")
            ->first();

        // acumulado GLOBAL (todos los distritos)
        $consumoPeriodo = Facturacion::whereBetween('fecha', [$fechaInicio, $fechaFin]) // usa la intersección ya calculada
        ->selectRaw("
        SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END) AS periodo_diesel,
        SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END) AS periodo_regular,
        SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END) AS periodo_especial
    ")
            ->first();

        /* Totales del contrato por combustible (IDs fijos 11,12,13 en ContratosDetalle) */
        $detalles = ContratosDetalle::where('id_contratos', $idcontrato)
            ->whereIn('id', [11, 12, 13])
            ->pluck('cantidad', 'id');

        $contratoDiesel   = (float)($detalles[11] ?? 0); // 11 = Diesel
        $contratoRegular  = (float)($detalles[12] ?? 0); // 12 = Regular
        $contratoEspecial = (float)($detalles[13] ?? 0); // 13 = Especial

        /** ==== CÁLCULOS Y FORMATEOS ==== */
        $galDiesel   = (float)($totPeriodo->gal_diesel ?? 0); // 10.000
        $galRegular  = (float)($totPeriodo->gal_regular ?? 0);
        $galEspecial = (float)($totPeriodo->gal_especial ?? 0);

        $dinDiesel   = (float)($totPeriodo->dinero_diesel ?? 0);
        $dinRegular  = (float)($totPeriodo->dinero_regular ?? 0);
        $dinEspecial = (float)($totPeriodo->dinero_especial ?? 0);

        $montoTotal  = $dinDiesel + $dinRegular + $dinEspecial;

        // Restantes = contrato - consumo DEL PERÍODO
        $restDiesel   = $contratoDiesel   - (float)($consumoPeriodo->periodo_diesel   ?? 0);
        $restRegular  = $contratoRegular  - (float)($consumoPeriodo->periodo_regular  ?? 0);
        $restEspecial = $contratoEspecial - (float)($consumoPeriodo->periodo_especial ?? 0);

        /* Formateos (miles y 2/3 decimales) */
        $f = fn($n, $d = 2) => number_format((float)$n, $d, '.', ',');
        $galDieselF   = $f($galDiesel,   3);
        $galRegularF  = $f($galRegular,  3);
        $galEspecialF = $f($galEspecial, 3);

        $dinDieselF   = $f($dinDiesel,   2);
        $dinRegularF  = $f($dinRegular,  2);
        $dinEspecialF = $f($dinEspecial, 2);
        $montoTotalF  = $f($montoTotal,  2);

        $restDieselF   = $f($restDiesel,   3);
        $restRegularF  = $f($restRegular,  3);
        $restEspecialF = $f($restEspecial, 3);














        /* ==== TABLA DETALLE ==== */
        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:12px;'>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:5%;'>N°</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>CANTIDAD</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>UNIDAD DE MEDIDA</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:35%;'>DESCRIPCIÓN (BIENES, SERVICIOS O CONSULTORÍA)</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>PRECIO UNITARIO</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>MONTO TOTAL</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>1</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galDieselF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>DIESEL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinDieselF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>2</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galRegularF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>REGULAR</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinRegularF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>3</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galEspecialF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>ESPECIAL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinEspecialF}</td>
        </tr>
        <tr>
            <td colspan='5' style='border:1px solid #000; padding:6px; text-align:right; font-weight:bold;'>TOTAL:</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold;'>\${$montoTotalF}</td>
        </tr>
    </table>
    <br>";

        /* ==== RESTANTE GALONES ==== */
        $tabla .= "
            <br><br>
        <p><small>*Nota: </small></p>
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:6px 4px; font-weight:bold;'>
                    RESTANTE GALONES
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    DIESEL: {$restDieselF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    REGULAR: {$restRegularF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    ESPECIAL: {$restEspecialF}
                </td>
            </tr>
        </table>
        <br>";

        /* ==== NOTA Y CIERRE ==== */
        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:16px 4px 6px 4px; text-align:justify; line-height:1.6;'>
                    En cumplimiento al artículo 162 literal d) de la Ley de Compras Públicas (LCP) y 63 del RLCP,
                    no habiendo más que hacer constar, firmamos y ratificamos la presente acta en dos de igual valor y contenido.
                </td>
            </tr>
        </table>
        <br> <br> <br>  <br>  <br> <br> <br>";

        /* ==== FIRMAS ==== */
        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:15px;'>
            <tr>
                <td style='width:55%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma<br>
                    {$infoExtra->nombre3}<br>
                    Administrador de Contrato<br>
                    ALCALDIA MUNICIPAL DE SANTA ANA NORTE.
                </td>
                <td style='width:50%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma y Sello<br>
                    {$infoContrato->proveedor}<br>
                    {$infoContrato->empresa}
                    <br>
                </td>
            </tr>
        </table>
        <br><br><br><br><br>";

        /* ==== RENDER ==== */
        $stylesheet = file_get_contents(public_path('css/csscontrato.css'));
        $mpdf->WriteHTML($stylesheet, 1);
        $mpdf->WriteHTML($tabla, 2);
        $mpdf->Output();
    }









    public function reporteContratoDistritoTodosSantaAnaNorte($desde, $hasta)
    {

        /* ==== MPDF ==== */
        $infoExtra = Extras::find(1);
        $mpdfOpts  = ['format' => 'LETTER'];
        if ($infoExtra && (int)$infoExtra->reporte === 1) {
            $mpdfOpts['tempDir'] = sys_get_temp_dir();
        }
        $mpdf = new \Mpdf\Mpdf($mpdfOpts);
        $mpdf->showImageErrors = false;
        $mpdf->SetTitle('Acta General');

        /* ==== Distritos (S.A. Norte) ==== */
        $arrayDistritos  = Distritos::orderBy('nombre', 'ASC')->get();
        $pilaIdDistritos = $arrayDistritos->pluck('id')->all();

        /* ==== Contrato y Fechas ==== */
        $infoContrato   = Contratos::findOrFail(2); // contrato general


        $fechaActual = Carbon::now('America/El_Salvador')->format('d-m-Y h:i A');


        setlocale(LC_TIME, 'es_ES.UTF-8');
        Carbon::setLocale('es');

        $fechaDesde     = Carbon::parse($desde)->startOfDay();
        $fechaHasta     = Carbon::parse($hasta)->endOfDay();

        $inicioContrato = Carbon::parse($infoContrato->fecha_desde)->startOfDay();
        $finContrato    = Carbon::parse($infoContrato->fecha_hasta)->endOfDay();

        // Intersección contrato ∩ rango solicitado
        $rangoIni = $inicioContrato->greaterThan($fechaDesde) ? $inicioContrato : $fechaDesde;
        $rangoFin = $finContrato->lessThan($fechaHasta) ? $finContrato : $fechaHasta;

        // Texto de fecha
        //$textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
        //    strtoupper($rangoFin->translatedFormat('j \\D\\E F Y'));

        $textoFechaHora = Carbon::now('America/El_Salvador')
            ->translatedFormat('j \\d\\e F Y h:i A');

        $textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
            strtoupper($rangoFin->translatedFormat('j \\D\\E F Y')) .
            ' - Generado el: '. $textoFechaHora;




        /* ==== Imágenes ==== */
        $logoGob = 'file://' . public_path('images/gobiernologo.jpg');
        $logoSAN = 'file://' . public_path('images/logo.png');






        $logoalcaldia = 'images/gobiernologo.jpg';

        $tabla = "
           <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif;'>
            <tr>
                <td style='width:25%; border:0.8px solid #000; padding:6px 8px;'>
                    <table width='100%'>
                        <tr>
                            <td style='width:30%; text-align:left;'>
                                <img src='{$logoalcaldia}' style='height:38px'>
                            </td>
                            <td style='width:70%; text-align:left; color:#104e8c; font-size:13px; font-weight:bold; line-height:1.3;'>
                                SANTA ANA NORTE<br>EL SALVADOR
                            </td>
                        </tr>
                    </table>
                </td>
                <td style='width:50%; border-top:0.8px solid #000; border-bottom:0.8px solid #000; padding:6px 8px; text-align:center; font-size:15px; font-weight:bold;'>
                    ACTA DE RECEPCIÓN PARCIAL<br>
                    <span style='font-size:13px; font-weight:normal;'>(bienes, servicios o consultorías)</span>
                </td>
                <td style='width:25%; border:0.8px solid #000; padding:0; vertical-align:top;'>
                    <table width='100%' style='font-size:10px;'>
                        <tr>
                            <td width='40%' style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Código:</strong></td>
                            <td width='60%' style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>UNCP-002-ACTA</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Versión:</strong></td>
                            <td style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>000</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; padding:4px 6px;'><strong>Fecha de vigencia:</strong></td>
                            <td style='padding:4px 6px; text-align:center;'>19/02/2026</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <br>";







        $vigenciaDesde = date("d-m-Y", strtotime($infoContrato->fecha_desde));
        $vigenciaHasta = date("d-m-Y", strtotime($infoContrato->fecha_hasta));
        $numeroRecepcion = 'R-' . now()->format('dmy');

        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:14px;'>
            <tr>
                <td style='padding:8px 4px;'>
                    <strong>1. &nbsp;<u>INFORMACIÓN GENERAL DE LA CONTRATACIÓN:</u></strong>
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Lugar, fecha y hora: ALCALDÍA MUNICIPAL DE SANTA ANA NORTE $textoFecha
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Referencia y nombre del Proceso de Contratación: {$infoContrato->proceso_ref} COMPRA DE COMBUSTIBLE PARA LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Número de contrato u orden de compra: N/A
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Método de Contratación: LICITACIÓN COMPETITIVA DE BIENES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Lugar de ejecución o de entrega: INSTALACIONES DE LA ALCALDIA MUNICIPAL DE SANTA ANA NORTE
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Nombre del contratista o consultor: GICO, S.A. DE C.V.
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Vigencia de la contratación: DOCE MESES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Fecha de orden de inicio: $vigenciaDesde
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Número de recepción: N/A
                </td>
            </tr>
        </table>
        <br>";








        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:8px 4px;'>
                    <strong>2. &nbsp;<u>DESCRIPCIÓN DE LA RECEPCIÓN</u></strong>
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                    El Administrador de este Contrato $infoExtra->nombre3, habiendo realizado las verificaciones respectivas establecidas en el contrato
                    respectivo y demás documentos contractuales, hacen constar que el contratista hace la entrega requerida según los documentos contractuales, por lo que
                    realizan la recepción parcial de conformidad a lo regulado en los Arts. 162 literal d), 82 literal e), todos de la LCP y art. 63 del RLCP, la cual
                    será anexada al informe de avance de la ejecución contractual.
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                    Se hace constar que los bienes cumplen con las condiciones y especificaciones técnicas descritas en el Documento de Solicitud y demás instrumentos de la
                    contratación, los cuales se detallan a continuación los bienes, por lo que se reciben a confirmidad.
                </td>
            </tr>
        </table>
        <br>";















        /* ==== QUERIES ==== */
        // Totales del PERÍODO (para mostrar consumo de esa semana/rango)
        $totPeriodo = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
            ->whereBetween('fecha', [$rangoIni, $rangoFin])
            ->selectRaw("
            SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END) AS gal_diesel,
            SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END) AS gal_regular,
            SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END) AS gal_especial,

            CAST(SUM(ROUND(CASE WHEN id_tipocombustible = 1 THEN cantidad * unitario ELSE 0 END, 2)) AS DECIMAL(18,2)) AS dinero_diesel,
            CAST(SUM(ROUND(CASE WHEN id_tipocombustible = 2 THEN cantidad * unitario ELSE 0 END, 2)) AS DECIMAL(18,2)) AS dinero_regular,
            CAST(SUM(ROUND(CASE WHEN id_tipocombustible = 3 THEN cantidad * unitario ELSE 0 END, 2)) AS DECIMAL(18,2)) AS dinero_especial,
            CAST(SUM(ROUND(cantidad * unitario, 2)) AS DECIMAL(18,2)) AS dinero_total
        ")
            ->first();

        // Totales ACUMULADOS desde el inicio del contrato hasta el FIN del rango
        // (esto es lo que se usa para los RESTANTES)
        $totAcumulado = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
            ->whereBetween('fecha', [$inicioContrato, $rangoFin])
            ->selectRaw("
            SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END) AS gal_diesel,
            SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END) AS gal_regular,
            SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END) AS gal_especial
        ")
            ->first();

        // Totales de contrato (IDs fijos 11=Diésel, 12=Regular, 13=Especial)
        $detalles = ContratosDetalle::where('id_contratos', 2)
            ->whereIn('id', [11, 12, 13])
            ->pluck('cantidad', 'id');

        $contratoDiesel   = (float)($detalles[11] ?? 0);
        $contratoRegular  = (float)($detalles[12] ?? 0);
        $contratoEspecial = (float)($detalles[13] ?? 0);

        /* ==== CÁLCULOS ==== */

        // Consumos del PERÍODO (para la tabla de esa semana/rango)
        $galDieselPeriodo   = (float)($totPeriodo->gal_diesel ?? 0);
        $galRegularPeriodo  = (float)($totPeriodo->gal_regular ?? 0);
        $galEspecialPeriodo = (float)($totPeriodo->gal_especial ?? 0);

        $dinDiesel   = (string)($totPeriodo->dinero_diesel ?? '0.00');
        $dinRegular  = (string)($totPeriodo->dinero_regular ?? '0.00');
        $dinEspecial = (string)($totPeriodo->dinero_especial ?? '0.00');
        $montoTotal  = (string)($totPeriodo->dinero_total  ?? '0.00');

        // Consumos ACUMULADOS (desde inicio contrato hasta fin del rango)
        $galDieselAcum   = (float)($totAcumulado->gal_diesel ?? 0);
        $galRegularAcum  = (float)($totAcumulado->gal_regular ?? 0);
        $galEspecialAcum = (float)($totAcumulado->gal_especial ?? 0);

        // Restantes = contrato - consumo ACUMULADO
        $restDiesel   = max(0, $contratoDiesel   - $galDieselAcum);
        $restRegular  = max(0, $contratoRegular  - $galRegularAcum);
        $restEspecial = max(0, $contratoEspecial - $galEspecialAcum);

        /* ==== FORMATEOS ==== */
        $fmt3 = fn($n) => number_format((float)$n, 3, '.', ','); // galones
        $fmt2 = fn($n) => number_format((float)$n, 2, '.', ','); // dinero

        $galDieselF   = $fmt3($galDieselPeriodo);
        $galRegularF  = $fmt3($galRegularPeriodo);
        $galEspecialF = $fmt3($galEspecialPeriodo);

        $dinDieselF   = $fmt2($dinDiesel);
        $dinRegularF  = $fmt2($dinRegular);
        $dinEspecialF = $fmt2($dinEspecial);
        $montoTotalF  = $fmt2($montoTotal);

        $restDieselF   = $fmt3($restDiesel);
        $restRegularF  = $fmt3($restRegular);
        $restEspecialF = $fmt3($restEspecial);

        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:12px;'>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:5%;'>N°</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>CANTIDAD</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>UNIDAD DE MEDIDA</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:35%;'>DESCRIPCIÓN (BIENES, SERVICIOS O CONSULTORÍA)</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>PRECIO UNITARIO</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>MONTO TOTAL</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>1</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galDieselF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>DIESEL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinDieselF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>2</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galRegularF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>REGULAR</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinRegularF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>3</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galEspecialF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>ESPECIAL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinEspecialF}</td>
        </tr>
        <tr>
            <td colspan='5' style='border:1px solid #000; padding:6px; text-align:right; font-weight:bold;'>TOTAL:</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold;'>\${$montoTotalF}</td>
        </tr>
    </table>
    <br>";





        $tabla .= "
            <br><br>
        <p><small>*Nota: </small></p>
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:6px 4px; font-weight:bold;'>
                    RESTANTE GALONES
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    DIESEL: {$restDieselF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    REGULAR: {$restRegularF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    ESPECIAL: {$restEspecialF}
                </td>
            </tr>
        </table>
        <br>";






        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:16px 4px 6px 4px; text-align:justify; line-height:1.6;'>
                    En cumplimiento al artículo 162 literal d) de la Ley de Compras Públicas (LCP) y 63 del RLCP,
                    no habiendo más que hacer constar, firmamos y ratificamos la presente acta en dos de igual valor y contenido.
                </td>
            </tr>
        </table>
        <br> <br> <br>  <br>  <br> <br> <br>";




        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:15px;'>
            <tr>
                <td style='width:55%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma<br>
                    {$infoExtra->nombre3}<br>
                    Administrador de Contrato<br>
                    ALCALDIA MUNICIPAL DE SANTA ANA NORTE.
                </td>
                <td style='width:50%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma y Sello<br>
                    {$infoContrato->proveedor}<br>
                    {$infoContrato->empresa}
                    <br>
                </td>
            </tr>
        </table>
        <br><br><br><br><br>";





        /* ==== RENDER ==== */
        $stylesheet = file_get_contents(public_path('css/csscontrato.css'));
        $mpdf->WriteHTML($stylesheet, 1);
        $mpdf->WriteHTML($tabla, 2);
        $mpdf->Output();
    }





    public function vistaReporteRendimiento()
    {
        $arrayEquipos = Equipo::orderBy('nombre', 'ASC')->get();

        return view('backend.admin.configuracion.reporte.rendimiento.vistareporterendimiento', compact('arrayEquipos'));
    }


    // Datos del Reporte de Rendimiento (los usan el PDF y el Excel). $equipos viene como "1,3,5"
    private function datosRendimiento($desde, $hasta, $equipos)
    {
        $idsEquipos = array_filter(explode(',', $equipos));
        $start = Carbon::parse($desde)->startOfDay();
        $end   = Carbon::parse($hasta)->endOfDay();

        $rows = DB::table('facturacion as f')
            ->join('equipos as e', 'e.id', '=', 'f.id_equipo')
            ->leftJoin('tipocombustible as tc', 'tc.id', '=', 'f.id_tipocombustible')
            ->select('f.id', 'f.id_equipo', 'e.nombre as equipo', 'e.placa', 'tc.nombre as combustible',
                'f.fecha', 'f.numero_factura', 'f.cantidad', 'f.unitario', 'f.km')
            ->whereBetween('f.fecha', [$start, $end])
            ->whereIn('f.id_equipo', $idsEquipos)
            ->orderBy('f.id_equipo')->orderBy('f.fecha')->orderBy('f.id')
            ->get();

        $equiposData = [];
        $cargas = [];
        $kmAnterior = [];

        foreach ($rows as $r) {
            $id = $r->id_equipo;
            $km = ($r->km !== null && trim($r->km) !== '') ? floatval(str_replace([',', ' '], '', $r->km)) : null;
            $galones = (float) $r->cantidad;
            $costo   = round($galones * (float) $r->unitario, 2);

            if (!isset($equiposData[$id])) {
                $equiposData[$id] = [
                    'equipo' => $r->equipo, 'placa' => $r->placa, 'facturas' => 0,
                    'total_galones' => 0.0, 'total_costo' => 0.0,
                    'km_inicio' => null, 'km_fin' => null, 'kms_recorridos' => 0.0,
                    'rendimiento' => null, 'costo_x_km' => null, 'combustibles' => [],
                ];
            }
            $eq =& $equiposData[$id];
            $eq['facturas']++;
            $eq['total_galones'] += $galones;
            $eq['total_costo']   += $costo;
            if ($km !== null) {
                if ($eq['km_inicio'] === null) { $eq['km_inicio'] = $km; }
                $eq['km_fin'] = $km;
            }
            $nombre = $r->combustible ?: 'SIN TIPO';
            $eq['combustibles'][$nombre] = ($eq['combustibles'][$nombre] ?? 0) + $galones;
            unset($eq);

            // Detalle de cada carga (para el Excel): km recorridos desde la carga anterior del mismo equipo
            $desdeAnterior = ($km !== null && isset($kmAnterior[$id])) ? $km - $kmAnterior[$id] : null;
            if ($km !== null) { $kmAnterior[$id] = $km; }
            $cargas[] = [
                'equipo' => $r->equipo, 'placa' => $r->placa, 'fecha' => $r->fecha, 'factura' => $r->numero_factura,
                'combustible' => $nombre, 'galones' => $galones, 'unitario' => (float) $r->unitario, 'costo' => $costo,
                'km' => $km, 'km_desde_anterior' => $desdeAnterior,
            ];
        }

        foreach ($equiposData as &$eq) {
            if ($eq['km_inicio'] !== null && $eq['km_fin'] !== null) {
                $eq['kms_recorridos'] = max(0, $eq['km_fin'] - $eq['km_inicio']);
            }
            if ($eq['total_galones'] > 0 && $eq['kms_recorridos'] > 0) {
                $eq['rendimiento'] = round($eq['kms_recorridos'] / $eq['total_galones'], 2);
                $eq['costo_x_km']  = round($eq['total_costo'] / $eq['kms_recorridos'], 4);
            }
            $eq['combustible'] = implode(', ', array_keys($eq['combustibles']));
        }
        unset($eq);

        $equiposData = array_values($equiposData);
        usort($equiposData, function ($x, $y) { return strnatcasecmp($x['equipo'], $y['equipo']); });
        usort($cargas, function ($x, $y) {
            return strnatcasecmp($x['equipo'], $y['equipo']) ?: strcmp($x['fecha'], $y['fecha']);
        });

        return [
            'equipos'     => $equiposData,
            'cargas'      => $cargas,
            'totalFacturas' => count($rows),
            'totalCosto'  => array_sum(array_column($equiposData, 'total_costo')),
            'periodo'     => 'Del ' . Carbon::parse($desde)->format('d-m-Y') . ' al ' . Carbon::parse($hasta)->format('d-m-Y'),
            'generado'    => Carbon::now('America/El_Salvador')->format('d-m-Y h:i A'),
        ];
    }

    public function generarPdfReporteRendimiento($desde, $hasta, $equipos)
    {
        $d = $this->datosRendimiento($desde, $hasta, $equipos);
        $e = function ($t) { return htmlspecialchars((string) $t, ENT_QUOTES, 'UTF-8'); };
        $n = function ($v, $dec) { return number_format((float) $v, $dec, '.', ','); };
        $logo = public_path('images/gobiernologo.jpg');

        $mpdf = new \Mpdf\Mpdf(['tempDir' => sys_get_temp_dir(), 'format' => 'LETTER-L',
            'margin_left' => 12, 'margin_right' => 12, 'margin_top' => 12, 'margin_bottom' => 14]);
        $mpdf->SetTitle('Reporte de Rendimiento de Combustible');
        $mpdf->showImageErrors = false;

        $mpdf->WriteHTML("
            body { font-family: Arial, sans-serif; color: #111827; font-size: 9pt; }
            table.datos { width: 100%; border-collapse: collapse; }
            table.datos th { background: #343a40; color: #fff; font-size: 7.5pt; padding: 5px 4px; border: 0.5px solid #343a40; }
            table.datos td { font-size: 8pt; padding: 4px; border-bottom: 0.5px solid #d1d5db; }
            table.datos tr.par td { background: #f3f4f6; }
            table.datos tr.total td { font-weight: bold; background: #e5e7eb; border-top: 1px solid #343a40; }
            .c { text-align: center; } .r { text-align: right; white-space: nowrap; }
            .sinkm { color: #9ca3af; font-style: italic; }
            .nota { font-size: 7.5pt; color: #4b5563; margin-top: 8px; line-height: 1.4; }
            .vacio { text-align: center; color: #6b7280; padding: 14px; }
        ", \Mpdf\HTMLParserMode::HEADER_CSS);

        $html = "
<table width='100%' style='border-collapse:collapse;'>
    <tr>
        <td style='width:24%; border:0.8px solid #000; padding:6px 8px;'>
            <table width='100%'><tr>
                <td style='width:30%;'><img src='{$logo}' style='height:36px'></td>
                <td style='color:#104e8c; font-size:9pt; font-weight:bold; line-height:1.3; white-space:nowrap;'>SANTA ANA NORTE<br>EL SALVADOR</td>
            </tr></table>
        </td>
        <td style='width:52%; border:0.8px solid #000; padding:6px 8px; text-align:center;'>
            <div style='font-size:13pt; font-weight:bold;'>CONTROL DE RENDIMIENTO</div>
            <div style='font-size:9.5pt; margin-top:3px;'><b>" . $e($d['periodo']) . "</b> &nbsp;·&nbsp; " . count($d['equipos']) . " equipo(s)</div>
        </td>
        <td style='width:24%; border:0.8px solid #000; padding:0;'>
            <table width='100%' style='border-collapse:collapse; font-size:8pt;'>
                <tr><td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 5px;'><b>Código:</b></td><td style='border-bottom:0.8px solid #000; padding:4px 5px;'></td></tr>
                <tr><td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 5px;'><b>Versión:</b></td><td style='border-bottom:0.8px solid #000; padding:4px 5px; text-align:center;'>000</td></tr>
                <tr><td style='border-right:0.8px solid #000; padding:4px 5px;'><b>Fecha de vigencia:</b></td><td style='padding:4px 5px;'></td></tr>
            </table>
        </td>
    </tr>
</table>
<div style='height:10px;'></div>
<table class='datos'>
    <thead>
    <tr>
        <th class='c' style='width:3%;'>#</th>
        <th style='text-align:left;'>Equipo</th>
        <th class='c' style='width:8%;'>Placa</th>
        <th class='c' style='width:9%;'>Combustible</th>
        <th class='r' style='width:6%;'>Facturas</th>
        <th class='r' style='width:8%;'>KM inicio</th>
        <th class='r' style='width:8%;'>KM fin</th>
        <th class='r' style='width:8%;'>KM recorridos</th>
        <th class='r' style='width:8%;'>Galones</th>
        <th class='r' style='width:8%;'>Rendimiento<br>(km/gal)</th>
        <th class='r' style='width:8%;'>Costo total</th>
        <th class='r' style='width:7%;'>Costo por km</th>
    </tr>
    </thead>
    <tbody>";

        if (empty($d['equipos'])) {
            $html .= "<tr><td colspan='12' class='vacio'>No existen registros de combustible para el período seleccionado.</td></tr>";
        }
        foreach ($d['equipos'] as $i => $eq) {
            $clase = $i % 2 ? " class='par'" : "";
            $sinKm = "<span class='sinkm'>—</span>";
            $html .= "
    <tr{$clase}>
        <td class='c'>" . ($i + 1) . "</td>
        <td>" . $e($eq['equipo']) . "</td>
        <td class='c'>" . $e($eq['placa']) . "</td>
        <td class='c'>" . $e($eq['combustible']) . "</td>
        <td class='r'>{$eq['facturas']}</td>
        <td class='r'>" . ($eq['km_inicio'] !== null ? $n($eq['km_inicio'], 0) : $sinKm) . "</td>
        <td class='r'>" . ($eq['km_fin'] !== null ? $n($eq['km_fin'], 0) : $sinKm) . "</td>
        <td class='r'>" . ($eq['kms_recorridos'] > 0 ? $n($eq['kms_recorridos'], 0) : $sinKm) . "</td>
        <td class='r'>" . $n($eq['total_galones'], 3) . "</td>
        <td class='r'><b>" . ($eq['rendimiento'] !== null ? $n($eq['rendimiento'], 2) : $sinKm) . "</b></td>
        <td class='r'>$" . $n($eq['total_costo'], 2) . "</td>
        <td class='r'>" . ($eq['costo_x_km'] !== null ? '$' . $n($eq['costo_x_km'], 4) : $sinKm) . "</td>
    </tr>";
        }
        $html .= "
    <tr class='total'>
        <td colspan='4'>TOTAL (" . count($d['equipos']) . " equipos)</td>
        <td class='r'>{$d['totalFacturas']}</td>
        <td colspan='5'></td>
        <td class='r'>$" . $n($d['totalCosto'], 2) . "</td>
        <td></td>
    </tr>
    </tbody>
</table>
<div class='nota'>
    <b>Cómo se calcula:</b> KM recorridos = KM de la última carga − KM de la primera carga del periodo.
    Rendimiento = KM recorridos ÷ galones cargados en el periodo. Costo por km = costo total ÷ KM recorridos.
    \"—\" indica que no hay KM suficientes registrados en las facturas para calcularlo.
</div>";

        $mpdf->SetHTMLFooter("<table width='100%' style='font-size:7pt; color:#6b7280;'><tr><td>Generado el {$d['generado']}</td><td style='text-align:right;'>Página {PAGENO} de {nb}</td></tr></table>");
        $mpdf->WriteHTML($html, \Mpdf\HTMLParserMode::HTML_BODY);
        $mpdf->Output('reporte_rendimiento.pdf', 'I');
    }

    public function generarExcelReporteRendimiento($desde, $hasta, $equipos)
    {
        $d = $this->datosRendimiento($desde, $hasta, $equipos);

        return Excel::download(new \App\Exports\ReporteRendimientoExcel($d),
            'reporte_rendimiento_' . $desde . '_al_' . $hasta . '.xlsx');
    }








    // *************************************************************************************************************










    /* =====================================================================
     *  ACTA DE RECEPCIÓN PARCIAL — contrato LCB-008-2026SAN (id 3)
     *  Los PDF (por distrito y general) conservan el formato aprobado.
     *  El Excel usa datosActaRecepcion().
     * ===================================================================== */

    // Acta por distrito en PDF: formato aprobado, se deja tal como estaba
    public function reporteContratoDistritoSantaAnaNorteV4($desde, $hasta, $idcontrato, $iddistrito)
    {
        /* ==== MPDF ==== */
        $infoExtra = Extras::find(1);
        $mpdfOpts  = ['format' => 'LETTER'];
        if ($infoExtra && (int)$infoExtra->reporte === 1) {
            $mpdfOpts['tempDir'] = sys_get_temp_dir();
        }
        $mpdf = new \Mpdf\Mpdf($mpdfOpts);
        $mpdf->showImageErrors = false;
        $mpdf->SetTitle('Acta Parcial Distrito');

        /* ==== DATOS BASE ==== */
        $infoContrato = Contratos::findOrFail($idcontrato);
        $infoDistrito = Distritos::findOrFail($iddistrito);

        setlocale(LC_TIME, 'es_ES.UTF-8');
        Carbon::setLocale('es');



        $fechaDesde     = Carbon::parse($desde)->startOfDay();
        $fechaHasta     = Carbon::parse($hasta)->endOfDay();
        $inicioContrato = Carbon::parse($infoContrato->fecha_desde)->startOfDay();
        $finContrato    = Carbon::parse($infoContrato->fecha_hasta)->endOfDay();

        $rangoIni = $inicioContrato->greaterThan($fechaDesde) ? $inicioContrato : $fechaDesde;
        $rangoFin = $finContrato->lessThan($fechaHasta) ? $finContrato : $fechaHasta;

        //$textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
        //    strtoupper($rangoFin->translatedFormat('j \\D\\E F Y'));


        $textoFechaHora = Carbon::now('America/El_Salvador')
            ->translatedFormat('j \\d\\e F Y h:i A');

        $textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
            strtoupper($rangoFin->translatedFormat('j \\D\\E F Y')) .
            ' - Generado el: '. $textoFechaHora;


        $vigenciaDesde   = date("d-m-Y", strtotime($infoContrato->fecha_desde));
        $vigenciaHasta   = date("d-m-Y", strtotime($infoContrato->fecha_hasta));
        $numeroRecepcion = 'R-' . now()->format('dmy');
        $logoalcaldia    = 'images/gobiernologo.jpg';





        $fechaInicioUsr = Carbon::parse($desde)->startOfDay();
        $fechaFinUsr    = Carbon::parse($hasta)->endOfDay();

        /** Intersección de rangos (contrato ∩ usuario) */
        $fechaInicio = $inicioContrato->greaterThan($fechaInicioUsr) ? $inicioContrato : $fechaInicioUsr;
        $fechaFin    = $finContrato->lessThan($fechaFinUsr) ? $finContrato : $fechaFinUsr;








        /* ==== ENCABEZADO ==== */
        $tabla = "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif;'>
        <tr>
            <td style='width:25%; border:0.8px solid #000; padding:6px 8px;'>
                <table width='100%'>
                    <tr>
                        <td style='width:30%; text-align:left;'>
                            <img src='{$logoalcaldia}' style='height:38px'>
                        </td>
                        <td style='width:70%; text-align:left; color:#104e8c; font-size:13px; font-weight:bold; line-height:1.3;'>
                            SANTA ANA NORTE<br>EL SALVADOR
                        </td>
                    </tr>
                </table>
            </td>
            <td style='width:50%; border-top:0.8px solid #000; border-bottom:0.8px solid #000; padding:6px 8px; text-align:center; font-size:15px; font-weight:bold;'>
                ACTA DE RECEPCIÓN PARCIAL<br>
                <span style='font-size:13px; font-weight:normal;'>(bienes, servicios o consultorías)</span>
            </td>
            <td style='width:25%; border:0.8px solid #000; padding:0; vertical-align:top;'>
                <table width='100%' style='font-size:10px;'>
                    <tr>
                        <td width='40%' style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Código:</strong></td>
                        <td width='60%' style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>UNCP-002-ACTA</td>
                    </tr>
                    <tr>
                        <td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Versión:</strong></td>
                        <td style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>000</td>
                    </tr>
                    <tr>
                        <td style='border-right:0.8px solid #000; padding:4px 6px;'><strong>Fecha de vigencia:</strong></td>
                        <td style='padding:4px 6px; text-align:center;'>19/02/2026</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
    <br>";



        /* ==== SECCIÓN 1 ==== */
        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:14px;'>
        <tr>
            <td style='padding:8px 4px;'>
                <strong>1. &nbsp;<u>INFORMACIÓN GENERAL DE LA CONTRATACIÓN:</u></strong>
            </td>
        </tr>
        <tr>
            <td style='padding:6px 4px;'>
                Lugar, fecha y hora: ALCALDÍA MUNICIPAL DE SANTA ANA NORTE (DISTRITO {$infoDistrito->nombre}) $textoFecha
            </td>
        </tr>
         <tr>
            <td style='padding:6px 4px;'>
                Referencia y nombre del Proceso de Contratación: {$infoContrato->proceso_ref} COMPRA DE COMBUSTIBLE PARA LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE
            </td>
        </tr>


            <tr>
                <td style='padding:6px 4px;'>
                    Número de contrato u orden de compra: N/A
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Método de Contratación: LICITACIÓN COMPETITIVA DE BIENES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Lugar de ejecución o de entrega: INSTALACIONES DE LA ALCALDIA MUNICIPAL DE SANTA ANA NORTE
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Nombre del contratista o consultor: GICO, S.A. DE C.V.
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Vigencia de la contratación: SEIS MESES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Fecha de orden de inicio: $vigenciaDesde
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Número de recepción: N/A
                </td>
            </tr>
    </table>
    <br>";

        /* ==== SECCIÓN 2 ==== */
        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
        <tr>
            <td style='padding:8px 4px;'>
                <strong>2. &nbsp;<u>DESCRIPCIÓN DE LA RECEPCIÓN</u></strong>
            </td>
        </tr>
        <tr>
            <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                El Administrador de este Contrato $infoExtra->nombre3, habiendo realizado las verificaciones respectivas establecidas en el contrato
                respectivo y demás documentos contractuales, hacen constar que el contratista hace la entrega requerida según los documentos contractuales, por lo que
                realizan la recepción parcial de conformidad a lo regulado en los Arts. 162 literal d), 82 literal e), todos de la LCP y art. 63 del RLCP, la cual
                será anexada al informe de avance de la ejecución contractual.
            </td>
        </tr>
        <tr>
            <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                Se hace constar que los bienes cumplen con las condiciones y especificaciones técnicas descritas en el Documento de Solicitud y demás instrumentos de la
                contratación, los cuales se detallan a continuación los bienes, por lo que se reciben a confirmidad.
            </td>
        </tr>
    </table>
    <br>";





        /** ==== QUERIES OPTIMIZADAS ==== */
        /* Totales del PERIODO (intersección) */
        $totPeriodo = Facturacion::where('id_distrito', $iddistrito)
            ->whereBetween('fecha', [$fechaInicio, $fechaFin])
            ->selectRaw("
        SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END)            AS gal_diesel,
        SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END)            AS gal_regular,
        SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END)            AS gal_especial,
        SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad * unitario ELSE 0 END) AS dinero_diesel,
        SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad * unitario ELSE 0 END) AS dinero_regular,
        SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad * unitario ELSE 0 END) AS dinero_especial
    ")
            ->first();

        // acumulado GLOBAL (todos los distritos)
        $consumoPeriodo = Facturacion::whereBetween('fecha', [$fechaInicio, $fechaFin]) // usa la intersección ya calculada
        ->selectRaw("
        SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END) AS periodo_diesel,
        SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END) AS periodo_regular,
        SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END) AS periodo_especial
    ")
            ->first();

        /* Totales del contrato por combustible (1 = Diesel, 2 = Regular, 3 = Especial), del contrato seleccionado */
        $detalles = ContratosDetalle::where('id_contratos', $idcontrato)
            ->selectRaw('id_combustible, SUM(cantidad) as cantidad')
            ->groupBy('id_combustible')
            ->pluck('cantidad', 'id_combustible');

        $contratoDiesel   = (float)($detalles[1] ?? 0);
        $contratoRegular  = (float)($detalles[2] ?? 0);
        $contratoEspecial = (float)($detalles[3] ?? 0);

        /** ==== CÁLCULOS Y FORMATEOS ==== */
        $galDiesel   = (float)($totPeriodo->gal_diesel ?? 0); // 10.000
        $galRegular  = (float)($totPeriodo->gal_regular ?? 0);
        $galEspecial = (float)($totPeriodo->gal_especial ?? 0);

        $dinDiesel   = (float)($totPeriodo->dinero_diesel ?? 0);
        $dinRegular  = (float)($totPeriodo->dinero_regular ?? 0);
        $dinEspecial = (float)($totPeriodo->dinero_especial ?? 0);

        $montoTotal  = $dinDiesel + $dinRegular + $dinEspecial;

        // Restantes = contrato - consumo DEL PERÍODO
        $restDiesel   = $contratoDiesel   - (float)($consumoPeriodo->periodo_diesel   ?? 0);
        $restRegular  = $contratoRegular  - (float)($consumoPeriodo->periodo_regular  ?? 0);
        $restEspecial = $contratoEspecial - (float)($consumoPeriodo->periodo_especial ?? 0);

        /* Formateos (miles y 2/3 decimales) */
        $f = fn($n, $d = 2) => number_format((float)$n, $d, '.', ',');
        $galDieselF   = $f($galDiesel,   3);
        $galRegularF  = $f($galRegular,  3);
        $galEspecialF = $f($galEspecial, 3);

        $dinDieselF   = $f($dinDiesel,   2);
        $dinRegularF  = $f($dinRegular,  2);
        $dinEspecialF = $f($dinEspecial, 2);
        $montoTotalF  = $f($montoTotal,  2);

        $restDieselF   = $f($restDiesel,   3);
        $restRegularF  = $f($restRegular,  3);
        $restEspecialF = $f($restEspecial, 3);














        /* ==== TABLA DETALLE ==== */
        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:12px;'>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:5%;'>N°</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>CANTIDAD</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>UNIDAD DE MEDIDA</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:35%;'>DESCRIPCIÓN (BIENES, SERVICIOS O CONSULTORÍA)</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>PRECIO UNITARIO</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>MONTO TOTAL</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>1</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galDieselF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>DIESEL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinDieselF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>2</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galRegularF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>REGULAR</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinRegularF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>3</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galEspecialF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>ESPECIAL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinEspecialF}</td>
        </tr>
        <tr>
            <td colspan='5' style='border:1px solid #000; padding:6px; text-align:right; font-weight:bold;'>TOTAL:</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold;'>\${$montoTotalF}</td>
        </tr>
    </table>
    <br>";

        /* ==== RESTANTE GALONES ==== */
        $tabla .= "
            <br><br>
        <p><small>*Nota: </small></p>
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:6px 4px; font-weight:bold;'>
                    RESTANTE GALONES
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    DIESEL: {$restDieselF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    REGULAR: {$restRegularF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    ESPECIAL: {$restEspecialF}
                </td>
            </tr>
        </table>
        <br>";

        /* ==== NOTA Y CIERRE ==== */
        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:16px 4px 6px 4px; text-align:justify; line-height:1.6;'>
                    En cumplimiento al artículo 162 literal d) de la Ley de Compras Públicas (LCP) y 63 del RLCP,
                    no habiendo más que hacer constar, firmamos y ratificamos la presente acta en dos de igual valor y contenido.
                </td>
            </tr>
        </table>
        <br> <br> <br>  <br>  <br> <br> <br>";

        /* ==== FIRMAS ==== */
        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:15px;'>
            <tr>
                <td style='width:55%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma<br>
                    {$infoExtra->nombre3}<br>
                    Administrador de Contrato<br>
                    ALCALDIA MUNICIPAL DE SANTA ANA NORTE.
                </td>
                <td style='width:50%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma y Sello<br>
                    {$infoContrato->proveedor}<br>
                    {$infoContrato->empresa}
                    <br>
                </td>
            </tr>
        </table>
        <br><br><br><br><br>";

        /* ==== RENDER ==== */
        $stylesheet = file_get_contents(public_path('css/csscontrato.css'));
        $mpdf->WriteHTML($stylesheet, 1);
        $mpdf->WriteHTML($tabla, 2);
        $mpdf->Output();
    }



    public function excelActaRecepcionV4($desde, $hasta, $idcontrato, $iddistrito)
    {
        $datos = $this->datosActaRecepcion($desde, $hasta, $idcontrato, $iddistrito == '0' ? null : $iddistrito);
        $nombre = 'acta_recepcion_' . ($datos['distrito'] ? Str::slug($datos['distrito']) : 'general') . '_' . $desde . '_al_' . $hasta . '.xlsx';

        return Excel::download(new \App\Exports\ActaRecepcionExcel($datos), $nombre);
    }

    // $iddistrito = null → acta general (todos los distritos)
    private function datosActaRecepcion($desde, $hasta, $idcontrato, $iddistrito)
    {
        $infoExtra    = Extras::find(1);
        $infoContrato = Contratos::findOrFail($idcontrato);
        $infoDistrito = $iddistrito ? Distritos::findOrFail($iddistrito) : null;

        Carbon::setLocale('es');

        // Periodo = rango pedido recortado a la vigencia del contrato
        $inicioContrato = Carbon::parse($infoContrato->fecha_desde)->startOfDay();
        $finContrato    = Carbon::parse($infoContrato->fecha_hasta)->endOfDay();
        $fechaDesde     = Carbon::parse($desde)->startOfDay();
        $fechaHasta     = Carbon::parse($hasta)->endOfDay();
        $rangoIni = $inicioContrato->greaterThan($fechaDesde) ? $inicioContrato : $fechaDesde;
        $rangoFin = $finContrato->lessThan($fechaHasta) ? $finContrato : $fechaHasta;

        $generado   = Carbon::now('America/El_Salvador');
        $textoFecha = mb_strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
            mb_strtoupper($rangoFin->translatedFormat('j \\D\\E F Y')) .
            ' - Generado el: ' . $generado->translatedFormat('j \\d\\e F Y h:i A');

        $nombres = [1 => 'DIESEL', 2 => 'REGULAR', 3 => 'ESPECIAL'];

        // Recibido en el periodo (del distrito o de todos los distritos)
        $periodo = Facturacion::whereNotNull('id_distrito')
            ->when($iddistrito, function ($q) use ($iddistrito) { return $q->where('id_distrito', $iddistrito); })
            ->whereBetween('fecha', [$rangoIni, $rangoFin])
            ->selectRaw('id_tipocombustible, SUM(cantidad) as galones, SUM(ROUND(cantidad * unitario, 2)) as monto')
            ->groupBy('id_tipocombustible')->get()->keyBy('id_tipocombustible');

        // Acumulado de todo el contrato desde su inicio hasta el fin del periodo (para el restante)
        $acumulado = Facturacion::whereNotNull('id_distrito')
            ->whereBetween('fecha', [$inicioContrato, $rangoFin])
            ->selectRaw('id_tipocombustible, SUM(cantidad) as galones, SUM(ROUND(cantidad * unitario, 2)) as monto')
            ->groupBy('id_tipocombustible')->get()->keyBy('id_tipocombustible');

        // Contratado por combustible (ya incluye los aumentos registrados)
        $contratado = ContratosDetalle::where('id_contratos', $idcontrato)
            ->selectRaw('id_combustible, SUM(cantidad) as galones, SUM(monto) as monto')
            ->groupBy('id_combustible')->get()->keyBy('id_combustible');

        $lineas = [];
        $restantes = [];
        $montoTotal = 0.0;
        foreach ($nombres as $id => $nombre) {
            $gal = (float) ($periodo[$id]->galones ?? 0);
            $mon = round((float) ($periodo[$id]->monto ?? 0), 2);
            $montoTotal += $mon;
            $lineas[] = ['numero' => count($lineas) + 1, 'galones' => $gal, 'combustible' => $nombre, 'monto' => $mon];

            $cGal = (float) ($contratado[$id]->galones ?? 0);
            $cMon = (float) ($contratado[$id]->monto ?? 0);
            $uGal = (float) ($acumulado[$id]->galones ?? 0);
            $uMon = (float) ($acumulado[$id]->monto ?? 0);
            $restantes[] = [
                'combustible' => $nombre,
                'contratado' => $cGal, 'consumido' => $uGal, 'restante' => $cGal - $uGal,
                'monto_contratado' => $cMon, 'monto_consumido' => $uMon, 'monto_restante' => $cMon - $uMon,
            ];
        }

        return [
            'titulo'          => $infoDistrito ? 'Acta parcial — Distrito ' . $infoDistrito->nombre : 'Acta general',
            'distrito'        => $infoDistrito->nombre ?? null,
            'lugar'           => 'ALCALDÍA MUNICIPAL DE SANTA ANA NORTE' . ($infoDistrito ? ' (DISTRITO ' . $infoDistrito->nombre . ')' : '') . ' ' . $textoFecha,
            'informacion'     => [
                'Lugar, fecha y hora'                                => null, // se llena con 'lugar'
                'Referencia y nombre del Proceso de Contratación'    => $infoContrato->proceso_ref . ' COMPRA DE COMBUSTIBLE PARA LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE',
                'Número de contrato u orden de compra'               => 'N/A',
                'Método de Contratación'                             => 'LICITACIÓN COMPETITIVA DE BIENES',
                'Lugar de ejecución o de entrega'                    => 'INSTALACIONES DE LA ALCALDIA MUNICIPAL DE SANTA ANA NORTE',
                'Nombre del contratista o consultor'                 => 'GICO, S.A. DE C.V.',
                'Vigencia de la contratación'                        => 'SEIS MESES',
                'Fecha de orden de inicio'                           => date('d-m-Y', strtotime($infoContrato->fecha_desde)),
                'Número de recepción'                                => 'N/A',
            ],
            'administrador'   => $infoExtra->nombre3,
            'proveedor'       => $infoContrato->proveedor,
            'empresa'         => $infoContrato->empresa,
            'lineas'          => $lineas,
            'montoTotal'      => $montoTotal,
            'restantes'       => $restantes,
            'periodoTexto'    => $rangoIni->format('d-m-Y') . ' al ' . $rangoFin->format('d-m-Y'),
            'generado'        => $generado->format('d-m-Y h:i A'),
        ];
    }



    // Acta general en PDF: formato aprobado, se deja tal como estaba
    public function reporteContratoDistritoTodosSantaAnaNorteV4($desde, $hasta, $idcontrato = 3)
    {

        /* ==== MPDF ==== */
        $infoExtra = Extras::find(1);
        $mpdfOpts  = ['format' => 'LETTER'];
        if ($infoExtra && (int)$infoExtra->reporte === 1) {
            $mpdfOpts['tempDir'] = sys_get_temp_dir();
        }
        $mpdf = new \Mpdf\Mpdf($mpdfOpts);
        $mpdf->showImageErrors = false;
        $mpdf->SetTitle('Acta General');

        /* ==== Distritos (S.A. Norte) ==== */
        $arrayDistritos  = Distritos::orderBy('nombre', 'ASC')->get();
        $pilaIdDistritos = $arrayDistritos->pluck('id')->all();

        /* ==== Contrato y Fechas ==== */
        $infoContrato   = Contratos::findOrFail($idcontrato); // contrato seleccionado

        $fechaActual = Carbon::now('America/El_Salvador')->format('d-m-Y h:i A');


        setlocale(LC_TIME, 'es_ES.UTF-8');
        Carbon::setLocale('es');

        $fechaDesde     = Carbon::parse($desde)->startOfDay();
        $fechaHasta     = Carbon::parse($hasta)->endOfDay();

        $inicioContrato = Carbon::parse($infoContrato->fecha_desde)->startOfDay();
        $finContrato    = Carbon::parse($infoContrato->fecha_hasta)->endOfDay();

        // Intersección contrato ∩ rango solicitado
        $rangoIni = $inicioContrato->greaterThan($fechaDesde) ? $inicioContrato : $fechaDesde;
        $rangoFin = $finContrato->lessThan($fechaHasta) ? $finContrato : $fechaHasta;

        // Texto de fecha
        //$textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
        //    strtoupper($rangoFin->translatedFormat('j \\D\\E F Y'));

        $textoFechaHora = Carbon::now('America/El_Salvador')
            ->translatedFormat('j \\d\\e F Y h:i A');

        $textoFecha = strtoupper($rangoIni->translatedFormat('j F')) . ' AL ' .
            strtoupper($rangoFin->translatedFormat('j \\D\\E F Y')) .
            ' - Generado el: '. $textoFechaHora;




        /* ==== Imágenes ==== */
        $logoGob = 'file://' . public_path('images/gobiernologo.jpg');
        $logoSAN = 'file://' . public_path('images/logo.png');






        $logoalcaldia = 'images/gobiernologo.jpg';

        $tabla = "
           <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif;'>
            <tr>
                <td style='width:25%; border:0.8px solid #000; padding:6px 8px;'>
                    <table width='100%'>
                        <tr>
                            <td style='width:30%; text-align:left;'>
                                <img src='{$logoalcaldia}' style='height:38px'>
                            </td>
                            <td style='width:70%; text-align:left; color:#104e8c; font-size:13px; font-weight:bold; line-height:1.3;'>
                                SANTA ANA NORTE<br>EL SALVADOR
                            </td>
                        </tr>
                    </table>
                </td>
                <td style='width:50%; border-top:0.8px solid #000; border-bottom:0.8px solid #000; padding:6px 8px; text-align:center; font-size:15px; font-weight:bold;'>
                    ACTA DE RECEPCIÓN PARCIAL<br>
                    <span style='font-size:13px; font-weight:normal;'>(bienes, servicios o consultorías)</span>
                </td>
                <td style='width:25%; border:0.8px solid #000; padding:0; vertical-align:top;'>
                    <table width='100%' style='font-size:10px;'>
                        <tr>
                            <td width='40%' style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Código:</strong></td>
                            <td width='60%' style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>UNCP-002-ACTA</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; border-bottom:0.8px solid #000; padding:4px 6px;'><strong>Versión:</strong></td>
                            <td style='border-bottom:0.8px solid #000; padding:4px 6px; text-align:center;'>000</td>
                        </tr>
                        <tr>
                            <td style='border-right:0.8px solid #000; padding:4px 6px;'><strong>Fecha de vigencia:</strong></td>
                            <td style='padding:4px 6px; text-align:center;'>19/02/2026</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>
        <br>";







        $vigenciaDesde = date("d-m-Y", strtotime($infoContrato->fecha_desde));
        $vigenciaHasta = date("d-m-Y", strtotime($infoContrato->fecha_hasta));
        $numeroRecepcion = 'R-' . now()->format('dmy');

        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:14px;'>
            <tr>
                <td style='padding:8px 4px;'>
                    <strong>1. &nbsp;<u>INFORMACIÓN GENERAL DE LA CONTRATACIÓN:</u></strong>
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Lugar, fecha y hora: ALCALDÍA MUNICIPAL DE SANTA ANA NORTE $textoFecha
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Referencia y nombre del Proceso de Contratación: {$infoContrato->proceso_ref} COMPRA DE COMBUSTIBLE PARA LOS DIFERENTES EQUIPOS DE LA MUNICIPALIDAD DE SANTA ANA NORTE
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Número de contrato u orden de compra: N/A
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Método de Contratación: LICITACIÓN COMPETITIVA DE BIENES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Lugar de ejecución o de entrega: INSTALACIONES DE LA ALCALDIA MUNICIPAL DE SANTA ANA NORTE
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Nombre del contratista o consultor: GICO, S.A. DE C.V.
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Vigencia de la contratación: SEIS MESES
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Fecha de orden de inicio: $vigenciaDesde
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px;'>
                    Número de recepción: N/A
                </td>
            </tr>
        </table>
        <br>";








        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:8px 4px;'>
                    <strong>2. &nbsp;<u>DESCRIPCIÓN DE LA RECEPCIÓN</u></strong>
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                    El Administrador de este Contrato $infoExtra->nombre3, habiendo realizado las verificaciones respectivas establecidas en el contrato
                    respectivo y demás documentos contractuales, hacen constar que el contratista hace la entrega requerida según los documentos contractuales, por lo que
                    realizan la recepción parcial de conformidad a lo regulado en los Arts. 162 literal d), 82 literal e), todos de la LCP y art. 63 del RLCP, la cual
                    será anexada al informe de avance de la ejecución contractual.
                </td>
            </tr>
            <tr>
                <td style='padding:6px 4px; text-align:justify; line-height:1.6;'>
                    Se hace constar que los bienes cumplen con las condiciones y especificaciones técnicas descritas en el Documento de Solicitud y demás instrumentos de la
                    contratación, los cuales se detallan a continuación los bienes, por lo que se reciben a confirmidad.
                </td>
            </tr>
        </table>
        <br>";















        /* ==== QUERIES ==== */
        // Totales del PERÍODO (para mostrar consumo de esa semana/rango)
        $totPeriodo = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
            ->whereBetween('fecha', [$rangoIni, $rangoFin])
            ->selectRaw("
            SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END) AS gal_diesel,
            SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END) AS gal_regular,
            SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END) AS gal_especial,

            CAST(SUM(ROUND(CASE WHEN id_tipocombustible = 1 THEN cantidad * unitario ELSE 0 END, 2)) AS DECIMAL(18,2)) AS dinero_diesel,
            CAST(SUM(ROUND(CASE WHEN id_tipocombustible = 2 THEN cantidad * unitario ELSE 0 END, 2)) AS DECIMAL(18,2)) AS dinero_regular,
            CAST(SUM(ROUND(CASE WHEN id_tipocombustible = 3 THEN cantidad * unitario ELSE 0 END, 2)) AS DECIMAL(18,2)) AS dinero_especial,
            CAST(SUM(ROUND(cantidad * unitario, 2)) AS DECIMAL(18,2)) AS dinero_total
        ")
            ->first();

        // Totales ACUMULADOS desde el inicio del contrato hasta el FIN del rango
        // (esto es lo que se usa para los RESTANTES)
        $totAcumulado = Facturacion::whereIn('id_distrito', $pilaIdDistritos)
            ->whereBetween('fecha', [$inicioContrato, $rangoFin])
            ->selectRaw("
            SUM(CASE WHEN id_tipocombustible = 1 THEN cantidad ELSE 0 END) AS gal_diesel,
            SUM(CASE WHEN id_tipocombustible = 2 THEN cantidad ELSE 0 END) AS gal_regular,
            SUM(CASE WHEN id_tipocombustible = 3 THEN cantidad ELSE 0 END) AS gal_especial
        ")
            ->first();

        /* Totales del contrato por combustible (1 = Diesel, 2 = Regular, 3 = Especial), del contrato seleccionado */
        $detalles = ContratosDetalle::where('id_contratos', $idcontrato)
            ->selectRaw('id_combustible, SUM(cantidad) as cantidad')
            ->groupBy('id_combustible')
            ->pluck('cantidad', 'id_combustible');

        $contratoDiesel   = (float)($detalles[1] ?? 0);
        $contratoRegular  = (float)($detalles[2] ?? 0);
        $contratoEspecial = (float)($detalles[3] ?? 0);

        /* ==== CÁLCULOS ==== */

        // Consumos del PERÍODO (para la tabla de esa semana/rango)
        $galDieselPeriodo   = (float)($totPeriodo->gal_diesel ?? 0);
        $galRegularPeriodo  = (float)($totPeriodo->gal_regular ?? 0);
        $galEspecialPeriodo = (float)($totPeriodo->gal_especial ?? 0);

        $dinDiesel   = (string)($totPeriodo->dinero_diesel ?? '0.00');
        $dinRegular  = (string)($totPeriodo->dinero_regular ?? '0.00');
        $dinEspecial = (string)($totPeriodo->dinero_especial ?? '0.00');
        $montoTotal  = (string)($totPeriodo->dinero_total  ?? '0.00');

        // Consumos ACUMULADOS (desde inicio contrato hasta fin del rango)
        $galDieselAcum   = (float)($totAcumulado->gal_diesel ?? 0);
        $galRegularAcum  = (float)($totAcumulado->gal_regular ?? 0);
        $galEspecialAcum = (float)($totAcumulado->gal_especial ?? 0);

        // Restantes = contrato - consumo ACUMULADO
        $restDiesel   = max(0, $contratoDiesel   - $galDieselAcum);
        $restRegular  = max(0, $contratoRegular  - $galRegularAcum);
        $restEspecial = max(0, $contratoEspecial - $galEspecialAcum);

        /* ==== FORMATEOS ==== */
        $fmt3 = fn($n) => number_format((float)$n, 3, '.', ','); // galones
        $fmt2 = fn($n) => number_format((float)$n, 2, '.', ','); // dinero

        $galDieselF   = $fmt3($galDieselPeriodo);
        $galRegularF  = $fmt3($galRegularPeriodo);
        $galEspecialF = $fmt3($galEspecialPeriodo);

        $dinDieselF   = $fmt2($dinDiesel);
        $dinRegularF  = $fmt2($dinRegular);
        $dinEspecialF = $fmt2($dinEspecial);
        $montoTotalF  = $fmt2($montoTotal);

        $restDieselF   = $fmt3($restDiesel);
        $restRegularF  = $fmt3($restRegular);
        $restEspecialF = $fmt3($restEspecial);

        $tabla .= "
    <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:12px;'>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:5%;'>N°</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>CANTIDAD</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:12%;'>UNIDAD DE MEDIDA</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:35%;'>DESCRIPCIÓN (BIENES, SERVICIOS O CONSULTORÍA)</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>PRECIO UNITARIO</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold; width:18%;'>MONTO TOTAL</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>1</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galDieselF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>DIESEL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinDieselF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>2</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galRegularF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>REGULAR</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinRegularF}</td>
        </tr>
        <tr>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>3</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>{$galEspecialF}</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>GALONES</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>ESPECIAL</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>N/A</td>
            <td style='border:1px solid #000; padding:6px; text-align:center;'>\${$dinEspecialF}</td>
        </tr>
        <tr>
            <td colspan='5' style='border:1px solid #000; padding:6px; text-align:right; font-weight:bold;'>TOTAL:</td>
            <td style='border:1px solid #000; padding:6px; text-align:center; font-weight:bold;'>\${$montoTotalF}</td>
        </tr>
    </table>
    <br>";





        $tabla .= "
            <br><br>
        <p><small>*Nota: </small></p>
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:6px 4px; font-weight:bold;'>
                    RESTANTE GALONES
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    DIESEL: {$restDieselF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    REGULAR: {$restRegularF}
                </td>
            </tr>
            <tr>
                <td style='padding:4px;'>
                    ESPECIAL: {$restEspecialF}
                </td>
            </tr>
        </table>
        <br>";






        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:13px;'>
            <tr>
                <td style='padding:16px 4px 6px 4px; text-align:justify; line-height:1.6;'>
                    En cumplimiento al artículo 162 literal d) de la Ley de Compras Públicas (LCP) y 63 del RLCP,
                    no habiendo más que hacer constar, firmamos y ratificamos la presente acta en dos de igual valor y contenido.
                </td>
            </tr>
        </table>
        <br> <br> <br>  <br>  <br> <br> <br>";




        $tabla .= "
        <table width='100%' style='border-collapse:collapse; font-family: Arial, sans-serif; font-size:15px;'>
            <tr>
                <td style='width:55%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma<br>
                    {$infoExtra->nombre3}<br>
                    Administrador de Contrato<br>
                    ALCALDIA MUNICIPAL DE SANTA ANA NORTE.
                </td>
                <td style='width:50%; padding:8px 4px; vertical-align:top;'>
                    F. <u>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</u><br>
                    Firma y Sello<br>
                    {$infoContrato->proveedor}<br>
                    {$infoContrato->empresa}
                    <br>
                </td>
            </tr>
        </table>
        <br><br><br><br><br>";





        /* ==== RENDER ==== */
        $stylesheet = file_get_contents(public_path('css/csscontrato.css'));
        $mpdf->WriteHTML($stylesheet, 1);
        $mpdf->WriteHTML($tabla, 2);
        $mpdf->Output();
    }

}
