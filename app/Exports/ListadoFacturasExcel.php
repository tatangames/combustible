<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

/**
 * Listado de facturas con los mismos filtros de la pantalla.
 * Fila 1: título, fila 2: filtros, luego el resumen por tipo de combustible,
 * después los encabezados, los datos y una fila de total.
 */
class ListadoFacturasExcel implements FromQuery, WithMapping, WithHeadings, WithColumnFormatting,
    ShouldAutoSize, WithCustomStartCell, WithEvents, WithTitle
{
    private $consulta;
    private $filtros;
    private $porProducto;
    private $numero = 0;

    public function __construct($consulta, array $filtros, $porProducto)
    {
        $this->consulta = $consulta;
        $this->filtros = $filtros;
        $this->porProducto = collect($porProducto);
    }

    // Fila donde van los encabezados del listado (después del resumen)
    private function filaEncabezado(): int
    {
        return 4 + 1 + $this->porProducto->count() + 1 + 2;
    }

    public function query()
    {
        return $this->consulta;
    }

    public function title(): string
    {
        return 'Facturas';
    }

    public function startCell(): string
    {
        return 'A' . $this->filaEncabezado();
    }

    public function headings(): array
    {
        return ['#', 'Fecha', '# Factura', 'Equipo', 'Placa', 'Producto', 'Distrito', 'Fondos',
            'Lugar de llenado', 'Galones', 'Precio unitario', 'Total', 'KM', 'Descripción'];
    }

    public function map($f): array
    {
        return [
            ++$this->numero,
            Date::PHPToExcel(strtotime($f->fecha . ' 12:00:00')),
            $f->numero_factura,
            $f->equipo,
            $f->placa,
            $f->producto,
            $f->distrito,
            $f->fondos,
            $f->lugar,
            (float) $f->cantidad,
            (float) $f->unitario,
            (float) $f->total,
            $f->km,
            $f->descripcion,
        ];
    }

    public function columnFormats(): array
    {
        return [
            'B' => 'dd-mm-yyyy',
            'J' => '#,##0.000',
            'K' => '"$"#,##0.00',
            'L' => '"$"#,##0.00',
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $hoja = $event->sheet->getDelegate();
                $ultima = $hoja->getHighestRow();

                $hoja->setCellValue('A1', 'Listado de facturas — Sistema de Control de Combustible');
                $hoja->setCellValue('A2', $this->filtros ? implode(' · ', $this->filtros) : 'Sin filtros: todas las facturas');
                $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(14);
                $hoja->getStyle('A2')->getFont()->setItalic(true);

                // Resumen por tipo de combustible
                $fila = 4;
                $hoja->setCellValue('A' . $fila, 'Resumen por tipo de combustible');
                $hoja->getStyle('A' . $fila)->getFont()->setBold(true)->setSize(12);
                $fila++;
                $hoja->fromArray(['Combustible', '', 'Facturas', 'Galones', 'Monto'], null, 'B' . $fila);
                $hoja->getStyle('B' . $fila . ':F' . $fila)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $hoja->getStyle('B' . $fila . ':F' . $fila)->getFill()->setFillType('solid')->getStartColor()->setRGB('343A40');
                $inicio = $fila + 1;
                foreach ($this->porProducto as $p) {
                    $fila++;
                    $hoja->setCellValue('B' . $fila, $p->producto);
                    $hoja->setCellValue('D' . $fila, (int) $p->facturas);
                    $hoja->setCellValue('E' . $fila, (float) $p->galones);
                    $hoja->setCellValue('F' . $fila, (float) $p->monto);
                }
                $fila++;
                $hoja->setCellValue('B' . $fila, 'TOTAL');
                if ($fila > $inicio) {
                    $hoja->setCellValue('D' . $fila, '=SUM(D' . $inicio . ':D' . ($fila - 1) . ')');
                    $hoja->setCellValue('F' . $fila, '=SUM(F' . $inicio . ':F' . ($fila - 1) . ')');
                }
                $hoja->getStyle('B' . $fila . ':F' . $fila)->getFont()->setBold(true);
                $hoja->getStyle('B' . $fila . ':F' . $fila)->getBorders()->getTop()->setBorderStyle('medium');
                $hoja->getStyle('D' . $inicio . ':D' . $fila)->getNumberFormat()->setFormatCode('#,##0');
                $hoja->getStyle('E' . $inicio . ':E' . $fila)->getNumberFormat()->setFormatCode('#,##0.000');
                $hoja->getStyle('F' . $inicio . ':F' . $fila)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                $hoja->getStyle('F' . $inicio . ':F' . ($fila - 1))->getFont()->getColor()->setRGB('047857');

                // Listado
                $enc = $this->filaEncabezado();
                $hoja->getStyle('A' . $enc . ':N' . $enc)->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
                $hoja->getStyle('A' . $enc . ':N' . $enc)->getFill()->setFillType('solid')->getStartColor()->setRGB('343A40');
                $hoja->freezePane('A' . ($enc + 1));
                $hoja->setAutoFilter('A' . $enc . ':N' . $ultima);

                if ($ultima > $enc) {
                    $total = $ultima + 1;
                    $hoja->setCellValue('I' . $total, 'TOTAL');
                    $hoja->setCellValue('L' . $total, '=SUBTOTAL(9,L' . ($enc + 1) . ':L' . $ultima . ')');
                    $hoja->getStyle('I' . $total . ':L' . $total)->getFont()->setBold(true);
                    $hoja->getStyle('L' . $total)->getNumberFormat()->setFormatCode('"$"#,##0.00');
                }
            },
        ];
    }
}
