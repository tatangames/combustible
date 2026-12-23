<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Reporte de Rendimiento en Excel: hoja "Resumen" (igual que el PDF) y hoja "Detalle de cargas"
 * con cada factura y los KM recorridos desde la carga anterior del mismo equipo.
 */
class ReporteRendimientoExcel implements WithMultipleSheets
{
    private $d;

    public function __construct(array $datos)
    {
        $this->d = $datos;
    }

    public function sheets(): array
    {
        return [
            new HojaRendimiento('Resumen', $this->d, function ($h, $d) { self::resumen($h, $d); }),
            new HojaRendimiento('Detalle de cargas', $this->d, function ($h, $d) { self::detalle($h, $d); }),
        ];
    }

    private static function encabezado($h, $d, $titulo, $ultimaCol, $fila)
    {
        $h->setCellValue('A1', 'CONTROL DE RENDIMIENTO — SANTA ANA NORTE');
        $h->setCellValue('A2', $titulo . ' · ' . $d['periodo'] . ' · Generado el ' . $d['generado']);
        $h->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $h->getStyle('A2')->getFont()->setItalic(true);
        $h->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $h->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->getFill()->setFillType('solid')->getStartColor()->setRGB('343A40');
        $h->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->getAlignment()->setWrapText(true);
        $h->freezePane('A' . ($fila + 1));
    }

    private static function resumen($h, $d)
    {
        $enc = 4;
        $h->fromArray(['#', 'Equipo', 'Placa', 'Combustible', 'Facturas', 'KM inicio', 'KM fin', 'KM recorridos',
            'Galones', 'Rendimiento (km/gal)', 'Costo total', 'Costo por km'], null, 'A' . $enc);
        self::encabezado($h, $d, 'Resumen por equipo', 'L', $enc);

        $fila = $enc;
        foreach ($d['equipos'] as $i => $eq) {
            $fila++;
            $h->fromArray([
                $i + 1, $eq['equipo'], $eq['placa'], $eq['combustible'], $eq['facturas'],
                $eq['km_inicio'], $eq['km_fin'], $eq['kms_recorridos'] > 0 ? $eq['kms_recorridos'] : null,
                round($eq['total_galones'], 3), $eq['rendimiento'], round($eq['total_costo'], 2), $eq['costo_x_km'],
            ], null, 'A' . $fila);
        }
        if ($fila === $enc) {
            $fila++;
            $h->setCellValue('A' . $fila, 'No existen registros de combustible para el período seleccionado.');
        } else {
            $h->getStyle('F' . ($enc + 1) . ':H' . $fila)->getNumberFormat()->setFormatCode('#,##0');
            $h->getStyle('I' . ($enc + 1) . ':I' . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
            $h->getStyle('J' . ($enc + 1) . ':J' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
            $h->getStyle('K' . ($enc + 1) . ':K' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
            $h->getStyle('L' . ($enc + 1) . ':L' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.0000');
            $h->getStyle('J' . ($enc + 1) . ':J' . $fila)->getFont()->setBold(true);
            $h->setAutoFilter('A' . $enc . ':L' . $fila);
        }

        $fila++;
        $h->setCellValue('A' . $fila, 'TOTAL (' . count($d['equipos']) . ' equipos)');
        $h->setCellValue('E' . $fila, $d['totalFacturas']);
        $h->setCellValue('K' . $fila, round($d['totalCosto'], 2));
        $h->getStyle('K' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
        $h->getStyle('A' . $fila . ':L' . $fila)->getFont()->setBold(true);
        $h->getStyle('A' . $fila . ':L' . $fila)->getFill()->setFillType('solid')->getStartColor()->setRGB('E5E7EB');

        $fila += 2;
        $h->setCellValue('A' . $fila, 'KM recorridos = KM de la última carga − KM de la primera carga del periodo. '
            . 'Rendimiento = KM recorridos ÷ galones. Celdas vacías: no hay KM suficientes registrados.');
        $h->getStyle('A' . $fila)->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

        foreach (['A' => 6, 'B' => 30, 'C' => 12, 'D' => 14, 'E' => 10, 'F' => 12, 'G' => 12, 'H' => 13,
                     'I' => 12, 'J' => 13, 'K' => 13, 'L' => 13] as $c => $w) {
            $h->getColumnDimension($c)->setWidth($w);
        }
        $h->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
    }

    private static function detalle($h, $d)
    {
        $enc = 4;
        $h->fromArray(['Equipo', 'Placa', 'Fecha', '# Factura', 'Combustible', 'Galones', 'Precio unitario',
            'Total', 'KM', 'KM desde carga anterior', 'Rendimiento de la carga (km/gal)'], null, 'A' . $enc);
        self::encabezado($h, $d, 'Detalle de cargas', 'K', $enc);

        $fila = $enc;
        foreach ($d['cargas'] as $c) {
            $fila++;
            $rend = ($c['km_desde_anterior'] !== null && $c['km_desde_anterior'] > 0 && $c['galones'] > 0)
                ? round($c['km_desde_anterior'] / $c['galones'], 2) : null;
            $h->fromArray([
                $c['equipo'], $c['placa'], Date::PHPToExcel(strtotime($c['fecha'] . ' 12:00:00')), (string) $c['factura'],
                $c['combustible'], round($c['galones'], 3), $c['unitario'], $c['costo'],
                $c['km'], $c['km_desde_anterior'], $rend,
            ], null, 'A' . $fila);
        }
        if ($fila > $enc) {
            $h->getStyle('C' . ($enc + 1) . ':C' . $fila)->getNumberFormat()->setFormatCode('dd-mm-yyyy');
            $h->getStyle('F' . ($enc + 1) . ':F' . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
            $h->getStyle('G' . ($enc + 1) . ':H' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
            $h->getStyle('I' . ($enc + 1) . ':J' . $fila)->getNumberFormat()->setFormatCode('#,##0');
            $h->getStyle('K' . ($enc + 1) . ':K' . $fila)->getNumberFormat()->setFormatCode('#,##0.00');
            $h->setAutoFilter('A' . $enc . ':K' . $fila);
        }
        $fila += 2;
        $h->setCellValue('A' . $fila, 'Rendimiento de la carga = KM desde la carga anterior ÷ galones de esta carga (aproximado).');
        $h->getStyle('A' . $fila)->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

        foreach (['A' => 30, 'B' => 12, 'C' => 12, 'D' => 11, 'E' => 13, 'F' => 11, 'G' => 13, 'H' => 12,
                     'I' => 11, 'J' => 14, 'K' => 16] as $col => $w) {
            $h->getColumnDimension($col)->setWidth($w);
        }
        $h->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
    }
}

/** Hoja genérica: delega el contenido a una función. */
class HojaRendimiento implements FromArray, WithEvents, WithTitle
{
    private $titulo;
    private $d;
    private $pintar;

    public function __construct($titulo, array $d, callable $pintar)
    {
        $this->titulo = $titulo;
        $this->d = $d;
        $this->pintar = $pintar;
    }

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return $this->titulo;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                ($this->pintar)($event->sheet->getDelegate(), $this->d);
            },
        ];
    }
}
