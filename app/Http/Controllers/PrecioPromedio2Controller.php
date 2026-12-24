<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use App\Traits\UserTraits;

class PrecioPromedio2Controller extends Controller
{
    use UserTraits;

    public function actionListarPrecioPromedio2($idopcion)
    {
        /******************* validar url **********************/
        $validarurl = $this->user_url($idopcion, 'ver');
        if ($validarurl != 'true') {
            return $validarurl;
        }
        /******************************************************/
        View::share('titulo', 'Reporte Cantidades y Equivalente 50KG');

        // Fetch filter options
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

        $tipos_mercados = DB::table('venta_arroz_raw')
            ->leftJoin('canales_venta', 'venta_arroz_raw.canal_venta', '=', 'canales_venta.canal_venta')
            ->where('venta_arroz_raw.tipo_item', 'MATERIAL')
            ->where('venta_arroz_raw.tipo_producto', 'PRODUCTO TERMINADO')
            ->select('canales_venta.tipo_mercado')
            ->whereNotNull('canales_venta.tipo_mercado')
            ->distinct()
            ->orderBy('canales_venta.tipo_mercado', 'asc')
            ->get();

        $empresas = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO')
            ->select('empresa_nombre')
            ->whereNotNull('empresa_nombre')
            ->distinct()
            ->orderBy('empresa_nombre', 'asc')
            ->get();

        $marcas = DB::table('venta_arroz_raw')
            ->leftJoin('productos', 'venta_arroz_raw.producto_nombre', '=', 'productos.nombre')
            ->where('venta_arroz_raw.tipo_item', 'MATERIAL')
            ->where('venta_arroz_raw.tipo_producto', 'PRODUCTO TERMINADO')
            ->select('productos.marca')
            ->whereNotNull('productos.marca')
            ->distinct()
            ->orderBy('productos.marca', 'asc')
            ->get();

        $ultima_actualizacion = DB::table('venta_arroz_raw')
            ->where('tipo_item', 'MATERIAL')
            ->where('tipo_producto', 'PRODUCTO TERMINADO')
            ->max('fecha_venta');

        return View::make(
            'pages/venta/preciospromedio2',
            [
                'idopcion' => $idopcion,
                'anios' => $anios,
                'tipos_clientes' => $tipos_clientes,
                'tipos_mercados' => $tipos_mercados,
                'empresas' => $empresas,
                'marcas' => $marcas,
                'ultima_actualizacion' => $ultima_actualizacion ? date('d/m/Y H:i', strtotime($ultima_actualizacion)) : 'N/A'
            ]
        );
    }

    private function getVentasQuery($filtros = [])
    {
        $query = DB::table('venta_arroz_raw')
            ->leftJoin('canales_venta', 'venta_arroz_raw.canal_venta', '=', 'canales_venta.canal_venta')
            ->leftJoin('productos', 'venta_arroz_raw.producto_nombre', '=', 'productos.nombre')
            ->where('venta_arroz_raw.tipo_item', 'MATERIAL')
            ->where('venta_arroz_raw.tipo_producto', 'PRODUCTO TERMINADO');

        if (!empty($filtros['anio'])) {
            $values = is_array($filtros['anio']) ? $filtros['anio'] : array_filter(explode(',', $filtros['anio']));
            if (!empty($values)) {
                $query->whereIn(DB::raw('EXTRACT(YEAR FROM venta_arroz_raw.fecha_venta)'), array_map('intval', $values));
            }
        }

        if (!empty($filtros['tipo_cliente'])) {
            $values = is_array($filtros['tipo_cliente']) ? $filtros['tipo_cliente'] : array_filter(explode(',', $filtros['tipo_cliente']));
            if (!empty($values)) {
                $query->whereIn('venta_arroz_raw.tipo_cliente', $values);
            }
        }

        if (!empty($filtros['tipo_mercado'])) {
            $values = is_array($filtros['tipo_mercado']) ? $filtros['tipo_mercado'] : array_filter(explode(',', $filtros['tipo_mercado']));
            if (!empty($values)) {
                $query->whereIn('canales_venta.tipo_mercado', $values);
            }
        }

        if (!empty($filtros['empresa'])) {
            $values = is_array($filtros['empresa']) ? $filtros['empresa'] : array_filter(explode(',', $filtros['empresa']));
            if (!empty($values)) {
                $query->whereIn('venta_arroz_raw.empresa_nombre', $values);
            }
        }

        if (!empty($filtros['marca'])) {
            $values = is_array($filtros['marca']) ? $filtros['marca'] : array_filter(explode(',', $filtros['marca']));
            if (!empty($values)) {
                $query->whereIn('productos.marca', $values);
            }
        }

        return $query;
    }

    public function actionAjaxFiltrosDependientes(Request $request)
    {
        try {
            $anio = $request->input('anio') ? (is_array($request->input('anio')) ? $request->input('anio') : array_filter(explode(',', $request->input('anio')))) : [];
            $tipo_cliente = $request->input('tipo_cliente') ? (is_array($request->input('tipo_cliente')) ? $request->input('tipo_cliente') : array_filter(explode(',', $request->input('tipo_cliente')))) : [];
            $tipo_mercado = $request->input('tipo_mercado') ? (is_array($request->input('tipo_mercado')) ? $request->input('tipo_mercado') : array_filter(explode(',', $request->input('tipo_mercado')))) : [];
            $empresa = $request->input('empresa') ? (is_array($request->input('empresa')) ? $request->input('empresa') : array_filter(explode(',', $request->input('empresa')))) : [];
            $marca = $request->input('marca') ? (is_array($request->input('marca')) ? $request->input('marca') : array_filter(explode(',', $request->input('marca')))) : [];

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
                ->whereNotNull('venta_arroz_raw.tipo_cliente')
                ->select('venta_arroz_raw.tipo_cliente')
                ->distinct()
                ->orderBy('venta_arroz_raw.tipo_cliente', 'asc')
                ->pluck('tipo_cliente')
                ->toArray();

            // 3. Tipos de Mercado (Dependiente de Año + Tipo Cliente)
            $tipos_mercados = $this->getVentasQuery(['anio' => $anio, 'tipo_cliente' => $tipo_cliente])
                ->whereNotNull('canales_venta.tipo_mercado')
                ->select('canales_venta.tipo_mercado')
                ->distinct()
                ->orderBy('canales_venta.tipo_mercado', 'asc')
                ->pluck('tipo_mercado')
                ->toArray();

            // 4. Empresas (Dependiente de Año + Tipo Cliente + Tipo Mercado)
            $empresas = $this->getVentasQuery(['anio' => $anio, 'tipo_cliente' => $tipo_cliente, 'tipo_mercado' => $tipo_mercado])
                ->whereNotNull('venta_arroz_raw.empresa_nombre')
                ->select('venta_arroz_raw.empresa_nombre')
                ->distinct()
                ->orderBy('venta_arroz_raw.empresa_nombre', 'asc')
                ->pluck('empresa_nombre')
                ->toArray();

            // 5. Marcas (Dependiente de Año + Tipo Cliente + Tipo Mercado + Empresa)
            $marcas = $this->getVentasQuery(['anio' => $anio, 'tipo_cliente' => $tipo_cliente, 'tipo_mercado' => $tipo_mercado, 'empresa' => $empresa])
                ->whereNotNull('productos.marca')
                ->select('productos.marca')
                ->distinct()
                ->orderBy('productos.marca', 'asc')
                ->pluck('marca')
                ->toArray();

            return response()->json([
                'success' => true,
                'anios' => array_values(array_filter($anios)),
                'tipos_clientes' => array_values(array_filter($tipos_clientes)),
                'tipos_mercados' => array_values(array_filter($tipos_mercados)),
                'empresas' => array_values(array_filter($empresas)),
                'marcas' => array_values(array_filter($marcas))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'error' => true,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function actionAjaxListarPrecioPromedio2(Request $request)
    {
        $anio = $request->input('anio');
        $tipo_cliente = $request->input('tipo_cliente');
        $tipo_mercado = $request->input('tipo_mercado');
        $empresa = $request->input('empresa');
        $marca = $request->input('marca');

        $query = $this->getVentasQuery([
            'anio' => $anio,
            'tipo_cliente' => $tipo_cliente,
            'tipo_mercado' => $tipo_mercado,
            'empresa' => $empresa,
            'marca' => $marca
        ])
            ->select(
                'venta_arroz_raw.peso_kilogramos',
                'venta_arroz_raw.producto_nombre',
                DB::raw('SUM(venta_arroz_raw.cantidad_unidades) as total_cantidad'),
                DB::raw('SUM((COALESCE(CAST(venta_arroz_raw.peso_kilogramos AS NUMERIC), 0) * venta_arroz_raw.cantidad_unidades) / 50.0) as total_cant_50kg')
            )
            ->groupBy('venta_arroz_raw.peso_kilogramos', 'venta_arroz_raw.producto_nombre')
            ->orderBy('venta_arroz_raw.peso_kilogramos', 'asc')
            ->orderBy('venta_arroz_raw.producto_nombre', 'asc');

        $data = $query->get();
        return response()->json($data);
    }

    public function actionExportarDetallePrecioPromedio2(Request $request)
    {
        $anio = $request->input('anio');
        $tipo_cliente = $request->input('tipo_cliente');
        $tipo_mercado = $request->input('tipo_mercado');
        $empresa = $request->input('empresa');
        $marca = $request->input('marca');

        // Filtros específicos del clic
        $peso_clic = $request->input('peso_clic');
        $producto_clic = $request->input('producto_clic');

        $query = $this->getVentasQuery([
            'anio' => $anio,
            'tipo_cliente' => $tipo_cliente,
            'tipo_mercado' => $tipo_mercado,
            'empresa' => $empresa,
            'marca' => $marca
        ])
            ->when($peso_clic, function ($q) use ($peso_clic) {
                if ($peso_clic === 'S/P')
                    return $q->whereNull('venta_arroz_raw.peso_kilogramos');
                return $q->where('venta_arroz_raw.peso_kilogramos', $peso_clic);
            })
            ->when($producto_clic, function ($q) use ($producto_clic) {
                if ($producto_clic === 'S/N')
                    return $q->whereNull('venta_arroz_raw.producto_nombre');
                return $q->where('venta_arroz_raw.producto_nombre', $producto_clic);
            })
            ->orderBy('venta_arroz_raw.fecha_venta', 'asc');

        $data = $query->get();

        if ($data->isEmpty()) {
            return "No hay datos para exportar";
        }

        $filename = "detalle_cantidades_50kg_" . date('Ymd_His') . ".csv";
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
