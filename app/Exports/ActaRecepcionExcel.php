<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

/**
 * Acta de recepción parcial en Excel (mismos datos que el PDF del acta).
 */
class ActaRecepcionExcel implements FromArray, WithEvents, WithTitle
{
    private $a;

    public function __construct(array $datos)
    {
        $this->a = $datos;
    }

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return 'Acta de recepción';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $h = $event->sheet->getDelegate();
                $a = $this->a;
                $oscuro = function ($rango) use ($h) {
                    $h->getStyle($rango)->getFont()->setBold(true);
                    $h->getStyle($rango)->getFill()->setFillType('solid')->getStartColor()->setRGB('E5E7EB');
                };
                $bordes = function ($rango) use ($h) {
                    $h->getStyle($rango)->getBorders()->getAllBorders()->setBorderStyle('thin');
                };

                $h->setCellValue('A1', 'ACTA DE RECEPCIÓN PARCIAL — SANTA ANA NORTE');
                $h->setCellValue('A2', $a['titulo'] . ' · Periodo ' . $a['periodoTexto']);
                $h->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $h->getStyle('A2')->getFont()->setItalic(true);

                // 1. Información general
                $fila = 4;
                $h->setCellValue('A' . $fila, '1. INFORMACIÓN GENERAL DE LA CONTRATACIÓN');
                $h->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(12);
                foreach ($a['informacion'] as $etiqueta => $valor) {
                    $fila++;
                    $h->setCellValue('A' . $fila, $etiqueta);
                    $h->setCellValue('D' . $fila, $valor ?? $a['lugar']);
                    $h->getStyle('D' . $fila)->getFont()->setBold(true);
                }

                // Detalle recibido en el periodo
                $fila += 2;
                $h->setCellValue('A' . $fila, '2. DETALLE DE LA RECEPCIÓN');
                $h->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(12);
                $fila++;
                $enc = $fila;
                $h->fromArray(['N°', 'Cantidad', 'Unidad de medida', 'Descripción', 'Precio unitario', 'Monto total'], null, 'A' . $fila);
                $oscuro('A' . $fila . ':F' . $fila);
                foreach ($a['lineas'] as $l) {
                    $fila++;
                    $h->fromArray([$l['numero'], round($l['galones'], 3), 'GALONES', $l['combustible'], 'N/A', round($l['monto'], 2)], null, 'A' . $fila);
                }
                $fila++;
                $h->setCellValue('E' . $fila, 'TOTAL:');
                $h->setCellValue('F' . $fila, '=SUM(F' . ($enc + 1) . ':F' . ($fila - 1) . ')');
                $h->getStyle('E' . $fila . ':F' . $fila)->getFont()->setBold(true);
                $h->getStyle('B' . ($enc + 1) . ':B' . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
                $h->getStyle('F' . ($enc + 1) . ':F' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                $bordes('A' . $enc . ':F' . $fila);

                // Restante del contrato
                $fila += 2;
                $h->setCellValue('A' . $fila, 'RESTANTE DEL CONTRATO (todos los distritos, desde el inicio del contrato)');
                $h->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(12);
                $fila++;
                $enc = $fila;
                $h->fromArray(['Combustible', 'Contratado (gal)', 'Consumido (gal)', 'Restante (gal)',
                    'Monto contratado', 'Monto consumido', 'Monto restante'], null, 'A' . $fila);
                $oscuro('A' . $fila . ':G' . $fila);
                foreach ($a['restantes'] as $r) {
                    $fila++;
                    $h->fromArray([$r['combustible'], round($r['contratado'], 3), round($r['consumido'], 3), round($r['restante'], 3),
                        round($r['monto_contratado'], 2), round($r['monto_consumido'], 2), round($r['monto_restante'], 2)], null, 'A' . $fila);
                }
                $h->getStyle('B' . ($enc + 1) . ':D' . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
                $h->getStyle('E' . ($enc + 1) . ':G' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                $h->getStyle('D' . ($enc + 1) . ':D' . $fila)->getFont()->setBold(true);
                $bordes('A' . $enc . ':G' . $fila);
                $fila++;
                $h->setCellValue('A' . $fila, 'Lo contratado incluye los aumentos registrados.');
                $h->getStyle('A' . $fila)->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

                // Firmas
                $fila += 3;
                $h->setCellValue('A' . $fila, $a['administrador']);
                $h->setCellValue('A' . ($fila + 1), 'Administrador de Contrato');
                $h->setCellValue('D' . $fila, $a['proveedor']);
                $h->setCellValue('D' . ($fila + 1), 'Firma y Sello');
                $h->getStyle('A' . $fila . ':G' . $fila)->getFont()->setBold(true);
                $h->getStyle('A' . $fila)->getBorders()->getTop()->setBorderStyle('thin');
                $h->getStyle('D' . $fila)->getBorders()->getTop()->setBorderStyle('thin');

                $h->setCellValue('A' . ($fila + 3), 'Generado el ' . $a['generado']);
                $h->getStyle('A' . ($fila + 3))->getFont()->setItalic(true)->getColor()->setRGB('6B7280');

                foreach (['A' => 8, 'B' => 18, 'C' => 18, 'D' => 18, 'E' => 18, 'F' => 18, 'G' => 18] as $c => $w) {
                    $h->getColumnDimension($c)->setWidth($w);
                }
                $h->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
            },
        ];
    }
}
