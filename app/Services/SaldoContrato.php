<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Saldo de un contrato por combustible: lo contratado (galones y monto, ya con aumentos)
 * menos lo facturado dentro de la vigencia del contrato.
 *
 * Usa la misma regla que el dashboard: cuentan las facturas que tienen distrito
 * y cuya fecha está entre fecha_desde y fecha_hasta del contrato.
 */
class SaldoContrato
{
    public static function vigente()
    {
        return DB::table('contratos')->where('vigente', 1)->first();
    }

    /**
     * @return array<int, object> indexado por id de combustible
     */
    public static function calcular($contrato): array
    {
        $detalle = DB::table('contratos_detalle as cd')
            ->join('tipocombustible as tc', 'tc.id', '=', 'cd.id_combustible')
            ->join('unidad_medida as um', 'um.id', '=', 'cd.id_unidad')
            ->where('cd.id_contratos', $contrato->id)
            ->groupBy('cd.id_combustible', 'tc.nombre', 'um.nombre')
            ->selectRaw('cd.id_combustible, tc.nombre as combustible, um.nombre as unidad,
                         SUM(cd.cantidad) as contratado, SUM(cd.monto) as monto_contratado')
            ->orderBy('cd.id_combustible')
            ->get();

        $consumo = DB::table('facturacion')
            ->whereNotNull('id_distrito')
            ->whereBetween('fecha', [$contrato->fecha_desde, $contrato->fecha_hasta])
            ->groupBy('id_tipocombustible')
            ->selectRaw('id_tipocombustible, SUM(cantidad) as galones,
                         CAST(SUM(ROUND(cantidad * unitario, 2)) AS DECIMAL(18,2)) as dinero')
            ->get()->keyBy('id_tipocombustible');

        $saldo = [];
        foreach ($detalle as $f) {
            $c = $consumo[$f->id_combustible] ?? null;

            $contratado = (float) $f->contratado;
            $monto = (float) $f->monto_contratado;
            $galones = (float) ($c->galones ?? 0);
            $dinero = (float) ($c->dinero ?? 0);

            $saldo[$f->id_combustible] = (object) [
                'id_combustible' => (int) $f->id_combustible,
                'combustible' => $f->combustible,
                'unidad' => $f->unidad,
                'contratado' => round($contratado, 4),
                'monto_contratado' => round($monto, 2),
                'tiene_monto' => $monto > 0,
                'consumido' => round($galones, 3),
                'dinero_consumido' => round($dinero, 2),
                'restante' => round($contratado - $galones, 3),
                'dinero_restante' => $monto > 0 ? round($monto - $dinero, 2) : null,
                'porcentaje' => $contratado > 0 ? round($galones / $contratado * 100, 1) : 0,
                'porcentaje_dinero' => $monto > 0 ? round($dinero / $monto * 100, 1) : null,
            ];
        }

        return $saldo;
    }

    /** ¿La fecha está dentro de la vigencia del contrato? */
    public static function dentroDeVigencia($contrato, string $fecha): bool
    {
        return $fecha >= $contrato->fecha_desde && $fecha <= $contrato->fecha_hasta;
    }
}
