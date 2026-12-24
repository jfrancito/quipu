<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;

class VentasPorMesController extends Controller
{
    use UserTraits;

    public function actionListarVentasPorMes($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Ventas por Mes');

        // Fetch filter data
        $anios = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO')
            ->select(DB::raw('EXTRACT(YEAR FROM fecha_venta) as anio'))
            ->distinct()
            ->orderBy('anio', 'desc')
            ->get();

        $tipos_clientes = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO')
            ->select('tipo_cliente')
            ->whereNotNull('tipo_cliente')
            ->distinct()
            ->orderBy('tipo_cliente', 'asc')
            ->get();

        $empresas = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO')
            ->select('empresa_nombre')
            ->whereNotNull('empresa_nombre')
            ->distinct()
            ->orderBy('empresa_nombre', 'asc')
            ->get();

        $ultima_actualizacion = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO')
            ->max('fecha_venta');

        return View::make(
            'pages/venta/ventasxmes',
            [
                'idopcion' => $idopcion,
                'anios' => $anios,
                'tipos_clientes' => $tipos_clientes,
                'empresas' => $empresas,
                'ultima_actualizacion' => $ultima_actualizacion ? date('d/m/Y H:i', strtotime($ultima_actualizacion)) : 'N/A'
            ]
        );
    }

    private function getVentasQuery($filtros = [])
    {
        $query = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO');

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM fecha_venta)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['tipo_cliente'])) {
            $values = is_array($filtros['tipo_cliente']) ? $filtros['tipo_cliente'] : array_filter(explode(',', $filtros['tipo_cliente']));
            if (!empty($values)) {
                $query->whereIn('tipo_cliente', $values);
            }
        }

        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                $query->whereIn('empresa_nombre', $values);
            }
        }

        return $query;
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $tipo_cliente = $request->input('tipo_cliente') ? (is_array($request->input('tipo_cliente')) ? $request->input('tipo_cliente') : array_filter(explode(',', $request->input('tipo_cliente')))) : [];
            $empresa = $request->input('empresa') ? (is_array($request->input('empresa')) ? $request->input('empresa') : array_filter(explode(',', $request->input('empresa')))) : [];

            // 1. Años (Independiente)
            $anios = DB::table('venta_arroz_raw')
                ->where('tipo_item', 'MATERIAL')
                ->where('tipo_producto', 'PRODUCTO TERMINADO')
                ->whereNotNull('fecha_venta')
                ->select(DB::raw('EXTRACT(YEAR FROM fecha_venta) as anio'))
                ->distinct()
                ->orderBy('anio', 'desc')
                ->pluck('anio')
                ->map(fn($v) => (int) $v)
                ->toArray();

            // 2. Tipos de Cliente (Dependiente de Año)
            $tipos_clientes = $this->getVentasQuery(['anio' => $anio])
                ->whereNotNull('tipo_cliente')
                ->select('tipo_cliente')
                ->distinct()
                ->orderBy('tipo_cliente', 'asc')
                ->pluck('tipo_cliente')
                ->toArray();

            // 3. Empresas (Dependiente de Año)
            $empresas = $this->getVentasQuery(['anio' => $anio])
                ->whereNotNull('empresa_nombre')
                ->select('empresa_nombre')
                ->distinct()
                ->orderBy('empresa_nombre', 'asc')
                ->pluck('empresa_nombre')
                ->toArray();

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'tipos_clientes' => array_values(array_filter($tipos_clientes)),
                'empresas' => array_values(array_filter($empresas))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxListarVentasPorMes(Request $request)
    {
        $anio = $request->input('anio');
        $tipo_cliente = $request->input('tipo_cliente');
        $empresa = $request->input('empresa');

        $query = $this->getVentasQuery([
            'anio' => $anio,
            'tipo_cliente' => $tipo_cliente,
            'empresa' => $empresa
        ])
            ->select(
                'peso_kilogramos',
                'producto_nombre',
                DB::raw('EXTRACT(MONTH FROM fecha_venta) as mes'),
                DB::raw('SUM(cantidad_unidades) as total_cantidad'),
                DB::raw('SUM(importe_total_con_igv) as total_venta')
            )
            ->groupBy('peso_kilogramos', 'producto_nombre', DB::raw('EXTRACT(MONTH FROM fecha_venta)'))
            ->orderBy('peso_kilogramos', 'asc')
            ->orderBy('producto_nombre', 'asc')
            ->orderBy('mes', 'asc');

        $data = $query->get();
        return response()->json($data);
    }

    public function actionExportarDetalleVentasPorMes(Request $request)
    {
        $anio = $request->input('anio');
        $tipo_cliente = $request->input('tipo_cliente');
        $empresa = $request->input('empresa');

        // Filtros específicos del clic
        $peso_clic = $request->input('peso_clic');
        $producto_clic = $request->input('producto_clic');
        $mes_clic = $request->input('mes_clic');

        $query = $this->getVentasQuery([
            'anio' => $anio,
            'tipo_cliente' => $tipo_cliente,
            'empresa' => $empresa
        ])
            ->when($peso_clic, function ($q) use ($peso_clic) {
                if ($peso_clic === 'S/P')
                    return $q->whereNull('peso_kilogramos');
                return $q->where('peso_kilogramos', $peso_clic);
            })
            ->when($producto_clic, function ($q) use ($producto_clic) {
                if ($producto_clic === 'S/N')
                    return $q->whereNull('producto_nombre');
                return $q->where('producto_nombre', $producto_clic);
            })
            ->when($mes_clic, function ($q) use ($mes_clic) {
                return $q->where(DB::raw('EXTRACT(MONTH FROM fecha_venta)'), $mes_clic);
            })
            ->orderBy('fecha_venta', 'asc');

        $data = $query->get();

        if ($data->isEmpty()) {
            return "No hay datos para exportar";
        }

        $filename = "detalle_ventas_" . date('Ymd_His') . ".csv";
        $headers = array(
            "Content-type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        );

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            $columns = array_keys((array) $data[0]);
            fputcsv($file, $columns, ';');

            foreach ($data as $row) {
                fputcsv($file, (array) $row, ';');
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}