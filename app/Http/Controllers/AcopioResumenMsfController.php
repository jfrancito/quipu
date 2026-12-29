<?php

namespace App\Http\Controllers;

use App\Traits\UserTraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;

class AcopioResumenMsfController extends Controller
{
    use UserTraits;

    public function actionListarResumenMsf($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Resumen MSF');

        $filtrosIniciales = Cache::remember('acopio_resumen_msf_filtros_v1', 600, function () {
            $anios = DB::table('acopio_arroz_raw')
                ->whereNotNull('anio_compra')
                ->select('anio_compra')
                ->distinct()
                ->orderBy('anio_compra', 'desc')
                ->get();

            $meses = DB::table('acopio_arroz_raw')
                ->whereNotNull('mes_numero_compra')
                ->select('mes_numero_compra')
                ->distinct()
                ->orderBy('mes_numero_compra', 'asc')
                ->get();

            $centros = DB::table('acopio_arroz_raw')
                ->whereNotNull('centro_acopio_nombre')
                ->select('centro_acopio_nombre')
                ->distinct()
                ->orderBy('centro_acopio_nombre', 'asc')
                ->get();

            $ultima_actualizacion = DB::table('acopio_arroz_raw')->max('fecha_entrada');

            // Último mes disponible del año más reciente (valor por defecto igual al Excel)
            $defaultAnio = $anios->first()->anio_compra ?? null;
            $defaultMes = $defaultAnio
                ? DB::table('acopio_arroz_raw')->where('anio_compra', $defaultAnio)->max('mes_numero_compra')
                : null;

            return compact('anios', 'meses', 'centros', 'ultima_actualizacion', 'defaultAnio', 'defaultMes');
        });

        return View::make('pages/acopio/resumenmsf', [
            'idopcion' => $idopcion,
            'anios' => $filtrosIniciales['anios'],
            'meses' => $filtrosIniciales['meses'],
            'centros' => $filtrosIniciales['centros'],
            'defaultAnio' => $filtrosIniciales['defaultAnio'],
            'defaultMes' => $filtrosIniciales['defaultMes'],
            'ultima_actualizacion' => $filtrosIniciales['ultima_actualizacion']
                ? date('d/m/Y H:i', strtotime($filtrosIniciales['ultima_actualizacion']))
                : 'N/A',
        ]);
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        $anio = $this->parseFilterArray($request->input('anio'));

        $anios = DB::table('acopio_arroz_raw')
            ->whereNotNull('anio_compra')
            ->select('anio_compra')
            ->distinct()
            ->orderBy('anio_compra', 'desc')
            ->pluck('anio_compra')
            ->toArray();

        $baseQuery = DB::table('acopio_arroz_raw')
            ->when(!empty($anio), fn($q) => $q->whereIn('anio_compra', $anio));

        $meses = (clone $baseQuery)
            ->whereNotNull('mes_numero_compra')
            ->select('mes_numero_compra')
            ->distinct()
            ->orderBy('mes_numero_compra', 'asc')
            ->pluck('mes_numero_compra')
            ->map(fn($m) => (int) $m)
            ->toArray();

        $centros = (clone $baseQuery)
            ->whereNotNull('centro_acopio_nombre')
            ->select('centro_acopio_nombre')
            ->distinct()
            ->orderBy('centro_acopio_nombre', 'asc')
            ->pluck('centro_acopio_nombre')
            ->toArray();

        return response()->json([
            'success' => true,
            'anios' => $anios,
            'meses' => $meses,
            'centros' => $centros,
        ]);
    }

    public function actionAjaxListarResumenMsf(Request $request)
    {
        $anio = $this->parseFilterArray($request->input('anio'));
        $mes = array_map('intval', $this->parseFilterArray($request->input('mes')));
        $centro = $this->parseFilterArray($request->input('centro'));

        $base = DB::table('acopio_arroz_raw')
            ->when(!empty($anio), fn($q) => $q->whereIn('anio_compra', $anio))
            ->when(!empty($mes), fn($q) => $q->whereIn('mes_numero_compra', $mes))
            ->when(!empty($centro), fn($q) => $q->whereIn('centro_acopio_nombre', $centro));

        $calidadExpr = "COALESCE(NULLIF(TRIM(calidad), ''), '(en blanco)')";
        $calidadOrderSql = "CASE UPPER({$calidadExpr})
            WHEN 'EXTRA' THEN 1
            WHEN 'SUPERIOR' THEN 2
            WHEN 'CORRIENTE' THEN 3
            WHEN 'POPULAR' THEN 4
            ELSE 5
        END";

        // Tabla 1: Centro -> Variedad -> Calidad (igual a PivotTable x1 de 03 Resumen-MSF)
        $detalle = (clone $base)
            ->select([
                DB::raw("COALESCE(NULLIF(TRIM(centro_acopio_nombre), ''), '(en blanco)') as centro_acopio_nombre"),
                DB::raw("COALESCE(NULLIF(TRIM(variedad_arroz), ''), '(en blanco)') as variedad_arroz"),
                DB::raw("COALESCE(NULLIF(TRIM(calidad), ''), '(en blanco)') as calidad"),
                DB::raw('SUM(COALESCE(peso_humedo_kg, 0)) as total_peso_humedo'),
                DB::raw('SUM(COALESCE(peso_seco_kg, 0)) as total_peso_seco'),
                DB::raw('SUM(COALESCE(importe_total_compra, 0)) as total_importe'),
            ])
            ->groupBy([
                DB::raw("COALESCE(NULLIF(TRIM(centro_acopio_nombre), ''), '(en blanco)')"),
                DB::raw("COALESCE(NULLIF(TRIM(variedad_arroz), ''), '(en blanco)')"),
                DB::raw("COALESCE(NULLIF(TRIM(calidad), ''), '(en blanco)')"),
            ])
            ->havingRaw('SUM(COALESCE(peso_humedo_kg, 0)) > 0')
            ->orderBy('centro_acopio_nombre', 'asc')
            ->orderBy('variedad_arroz', 'asc')
            ->orderByRaw($calidadOrderSql . ' ASC')
            ->get();

        // Tabla 2: Resumen por Calidad (igual a PivotTable x2 de 03 Resumen-MSF)
        $resumenCalidad = (clone $base)
            ->select([
                DB::raw("COALESCE(NULLIF(TRIM(calidad), ''), '(en blanco)') as calidad"),
                DB::raw('SUM(COALESCE(peso_humedo_kg, 0)) as total_peso_humedo'),
                DB::raw('SUM(COALESCE(peso_seco_kg, 0)) as total_peso_seco'),
                DB::raw('SUM(COALESCE(importe_total_compra, 0)) as total_importe'),
            ])
            ->groupBy(DB::raw("COALESCE(NULLIF(TRIM(calidad), ''), '(en blanco)')"))
            ->havingRaw('SUM(COALESCE(peso_humedo_kg, 0)) > 0')
            ->orderByRaw($calidadOrderSql . ' ASC')
            ->get();

        return response()->json([
            'success' => true,
            'detalle' => $detalle,
            'resumen_calidad' => $resumenCalidad,
        ]);
    }

    public function actionExportarDetalleResumenMsf(Request $request)
    {
        $anio = $this->parseFilterArray($request->input('anio'));
        $mes = array_map('intval', $this->parseFilterArray($request->input('mes')));
        $centroFiltro = $this->parseFilterArray($request->input('centro_filtro'));

        $centro = $request->input('centro');
        $variedad = $request->input('variedad');
        $calidad = $request->input('calidad');

        $query = DB::table('acopio_arroz_raw')
            ->when(!empty($anio), fn($q) => $q->whereIn('anio_compra', $anio))
            ->when(!empty($mes), fn($q) => $q->whereIn('mes_numero_compra', $mes))
            ->when(!empty($centroFiltro), fn($q) => $q->whereIn('centro_acopio_nombre', $centroFiltro))
            ->when($centro, function ($q) use ($centro) {
                return $centro === '(en blanco)'
                    ? $q->where(fn($s) => $s->whereNull('centro_acopio_nombre')->orWhereRaw("TRIM(centro_acopio_nombre) = ''"))
                    : $q->where('centro_acopio_nombre', $centro);
            })
            ->when($variedad, function ($q) use ($variedad) {
                return $variedad === '(en blanco)'
                    ? $q->where(fn($s) => $s->whereNull('variedad_arroz')->orWhereRaw("TRIM(variedad_arroz) = ''"))
                    : $q->where('variedad_arroz', $variedad);
            })
            ->when($calidad, function ($q) use ($calidad) {
                return $calidad === '(en blanco)'
                    ? $q->where(fn($s) => $s->whereNull('calidad')->orWhereRaw("TRIM(calidad) = ''"))
                    : $q->where('calidad', $calidad);
            })
            ->orderBy('fecha_entrada', 'desc');

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return response('No hay datos para exportar', 200);
        }

        $filename = 'detalle_resumen_msf_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename={$filename}",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($rows) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            $columns = array_keys((array) $rows[0]);
            fputcsv($file, $columns, ';');
            foreach ($rows as $row) {
                fputcsv($file, (array) $row, ';');
            }
            fclose($file);
        }, 200, $headers);
    }

    private function parseFilterArray($input): array
    {
        if (empty($input)) {
            return [];
        }
        $arr = is_array($input) ? $input : explode(',', (string) $input);
        return array_values(array_filter(array_map('trim', $arr), fn($v) => $v !== ''));
    }
}
