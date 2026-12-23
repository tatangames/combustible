<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Excel de los reportes de combustible (Reportes → Equipos y Reportes → Factura),
 * con los mismos datos que su PDF.
 * Encabezado, detalle de facturas con total y resumen por tipo de combustible.
 */
class ReporteEquiposFechaExcel implements FromArray, WithEvents, WithTitle
{
    private $d;

    public function __construct(array $datos)
    {
        $this->d = $datos;
    }

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return 'Reporte';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $h = $event->sheet->getDelegate();
                $d = $this->d;
                $conLugar = $d['mostrarColumnaLugar'];

                $consolidado = !empty($d['consolidado']);
                if ($consolidado) {
                    $columnas = ['#', 'Equipo', 'Placa', 'Facturas', 'Galones', 'Total'];
                } else {
                    $columnas = ['#', 'Fecha', 'Equipo', 'Placa', '# Factura', 'Producto', 'Descripción'];
                    if ($conLugar) { $columnas[] = 'Lugar de llenado'; }
                    $columnas = array_merge($columnas, ['Galones', 'KM', 'Precio unitario', 'Total']);
                }
                $ultimaCol = chr(ord('A') + count($columnas) - 1);
                $col = function ($nombre) use ($columnas) { return chr(ord('A') + array_search($nombre, $columnas)); };

                // Encabezado
                $h->setCellValue('A1', 'REPORTE DE COMBUSTIBLE — SANTA ANA NORTE');
                $h->setCellValue('A2', $d['gasolinera']);
                $fila = 3;
                if ($d['destacado']) { $h->setCellValue('A' . $fila++, $d['destacado']); }
                $h->setCellValue('A' . $fila++, $d['filtros']);
                $h->setCellValue('A' . $fila++, $d['periodo']);
                $h->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $h->getStyle('A2:A' . ($fila - 1))->getFont()->setItalic(true);
                $fila++;

                // Detalle
                $enc = $fila;
                $h->fromArray($columnas, null, 'A' . $enc);
                $h->getStyle('A' . $enc . ':' . $ultimaCol . $enc)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $h->getStyle('A' . $enc . ':' . $ultimaCol . $enc)->getFill()->setFillType('solid')->getStartColor()->setRGB('343A40');

                $i = 0;
                if ($consolidado) {
                    foreach ($d['filasEquipos'] as $f) {
                        $fila++;
                        $h->fromArray([++$i, $f['equipo'], $f['placa'], $f['facturas'], round($f['galones'], 3), round($f['monto'], 2)], null, 'A' . $fila);
                    }
                } else {
                    foreach ($d['arrayFactura'] as $f) {
                        $fila++;
                        $valores = [++$i, Date::PHPToExcel(strtotime($f->fecha . ' 12:00:00')), $f->equipo, $f->placa,
                            (string) $f->numero_factura, $f->producto, $f->descripcion];
                        if ($conLugar) { $valores[] = $f->lugar; }
                        $valores = array_merge($valores, [(float) $f->cantidad, $f->km, (float) $f->unitario, (float) $f->monto]);
                        $h->fromArray($valores, null, 'A' . $fila);
                    }
                }
                if ($i === 0) {
                    $fila++;
                    $h->setCellValue('A' . $fila, 'No hay facturas con estos filtros en el periodo seleccionado.');
                    $h->getStyle('A' . $fila)->getFont()->setItalic(true)->getColor()->setRGB('6B7280');
                }

                if ($i > 0) {
                    if (!$consolidado) {
                        $h->getStyle($col('Fecha') . ($enc + 1) . ':' . $col('Fecha') . $fila)->getNumberFormat()->setFormatCode('dd-mm-yyyy');
                        $h->getStyle($col('Precio unitario') . ($enc + 1) . ':' . $col('Precio unitario') . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                    }
                    $h->getStyle($col('Galones') . ($enc + 1) . ':' . $col('Galones') . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
                    $h->getStyle($col('Total') . ($enc + 1) . ':' . $col('Total') . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                    $h->setAutoFilter('A' . $enc . ':' . $ultimaCol . $fila);
                }
                $h->freezePane('A' . ($enc + 1));

                // Total del detalle (solo monto)
                $fila++;
                $h->setCellValue('A' . $fila, $consolidado ? 'TOTAL (' . $i . ' equipos)' : 'TOTAL (' . $i . ' facturas)');
                if ($consolidado) { $h->setCellValue($col('Facturas') . $fila, $d['totalFacturas']); }
                $h->setCellValue($col('Total') . $fila, round($d['totalMonto'], 2));
                $h->getStyle($col('Total') . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                $h->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->getFont()->setBold(true);
                $h->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->getFill()->setFillType('solid')->getStartColor()->setRGB('E5E7EB');
                $h->getStyle('A' . $fila . ':' . $ultimaCol . $fila)->getBorders()->getTop()->setBorderStyle('medium');

                // Resumen por tipo de combustible
                $fila += 2;
                $h->setCellValue('B' . $fila, 'Resumen por tipo de combustible');
                $h->getStyle('B' . $fila)->getFont()->setBold(true)->setSize(12)->getColor()->setRGB('104E8C');
                $fila++;
                $h->fromArray(['Combustible', 'Facturas', 'Galones', 'Monto'], null, 'B' . $fila);
                $h->getStyle('B' . $fila . ':E' . $fila)->getFont()->setBold(true);
                $h->getStyle('B' . $fila . ':E' . $fila)->getFill()->setFillType('solid')->getStartColor()->setRGB('E5E7EB');
                $inicio = $fila + 1;
                foreach ($d['resumen'] as $r) {
                    $fila++;
                    $h->fromArray([$r['nombre'], $r['facturas'], round($r['galones'], 3), round($r['monto'], 2)], null, 'B' . $fila);
                }
                $fila++;
                $h->setCellValue('B' . $fila, 'TOTAL');
                $h->setCellValue('C' . $fila, '=SUM(C' . $inicio . ':C' . ($fila - 1) . ')');
                $h->setCellValue('E' . $fila, '=SUM(E' . $inicio . ':E' . ($fila - 1) . ')');
                $h->getStyle('B' . $fila . ':E' . $fila)->getFont()->setBold(true);
                $h->getStyle('B' . $fila . ':E' . $fila)->getBorders()->getTop()->setBorderStyle('medium');
                $h->getStyle('D' . $inicio . ':D' . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
                $h->getStyle('E' . $inicio . ':E' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');

                // Firmas
                $fila += 3;
                $h->setCellValue('C' . $fila, $d['firma1']);
                $h->setCellValue('C' . ($fila + 1), $d['cargo1']);
                $h->setCellValue($col('Galones') . $fila, $d['firma2']);
                $h->setCellValue($col('Galones') . ($fila + 1), $d['cargo2']);
                $h->getStyle('C' . $fila)->getBorders()->getTop()->setBorderStyle('thin');
                $h->getStyle($col('Galones') . $fila)->getBorders()->getTop()->setBorderStyle('thin');
                $h->getStyle('C' . ($fila + 1) . ':' . $ultimaCol . ($fila + 1))->getFont()->getColor()->setRGB('4B5563');

                // Anchos
                foreach (range('A', $ultimaCol) as $c) { $h->getColumnDimension($c)->setAutoSize(true); }
                $h->getColumnDimension('A')->setAutoSize(false)->setWidth(7);

                $h->getPageSetup()->setOrientation('landscape')->setFitToWidth(1)->setFitToHeight(0);
            },
        ];
    }
}
