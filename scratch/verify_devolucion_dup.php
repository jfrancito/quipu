<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

// 1. DEVOLUCION en PostgreSQL para 2026 Mes 1
$pgDevolucion = DB::table('nota_credito_arroz as nc')
    ->leftJoin('tipomotivonc as tm', function ($join) {
        $join->on(DB::raw("TRIM(UPPER(nc.motivo_emision))"), '=', DB::raw("TRIM(UPPER(tm.motivo_emision))"));
    })
    ->whereRaw("EXTRACT(YEAR FROM nc.fecha) = 2026 AND EXTRACT(MONTH FROM nc.fecha) = 1")
    ->whereRaw("COALESCE(tm.tipo_motivo, 'OTROS') = 'DEVOLUCION'")
    ->selectRaw("SUM(nc.monto) as total_monto, COUNT(*) as cant")
    ->first();

echo "PostgreSQL DEVOLUCION 2026-01:\n";
echo "  Total Monto: " . number_format($pgDevolucion->total_monto, 2) . "\n";
echo "  Total Filas: " . $pgDevolucion->cant . "\n";

// 2. Detalle de notas de devolución en PostgreSQL
$pgNotasDev = DB::table('nota_credito_arroz as nc')
    ->leftJoin('tipomotivonc as tm', function ($join) {
        $join->on(DB::raw("TRIM(UPPER(nc.motivo_emision))"), '=', DB::raw("TRIM(UPPER(tm.motivo_emision))"));
    })
    ->whereRaw("EXTRACT(YEAR FROM nc.fecha) = 2026 AND EXTRACT(MONTH FROM nc.fecha) = 1")
    ->whereRaw("COALESCE(tm.tipo_motivo, 'OTROS') = 'DEVOLUCION'")
    ->selectRaw("nc.serie, nc.numero, nc.docformal, COUNT(*) as cant_items, SUM(nc.monto) as monto_nota")
    ->groupBy('nc.serie', 'nc.numero', 'nc.docformal')
    ->get();

echo "\nNotas de Devolución en PG 2026-01 (" . $pgNotasDev->count() . " notas):\n";
foreach ($pgNotasDev as $nd) {
    echo "  Serie-Num: {$nd->serie}-{$nd->numero} | DocFormal: {$nd->docformal} | Items: {$nd->cant_items} | Monto: " . number_format($nd->monto_nota, 2) . "\n";
}

// 3. Ahora leemos del drilldown CSV del Excel
$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
fgetcsv($fp);
fgetcsv($fp);
fgetcsv($fp);

$excelDevMonto = 0;
$excelDevFilas = 0;
$montoPorNotaExcel = [];
while (($row = fgetcsv($fp)) !== false) {
    if (count($row) < 5) continue;
    $motivoEmision = trim($row[5] ?? '');
    // En tipomotivonc, DEVOLUCION POR ITEM y DEVOLUCION TOTAL son DEVOLUCION
    if (stripos($motivoEmision, 'DEVOLUCION') !== false) {
        $sn = trim($row[6]);
        $monto = floatval($row[19]);
        $excelDevMonto += $monto;
        $excelDevFilas++;
        $montoPorNotaExcel[$sn] = ($montoPorNotaExcel[$sn] ?? 0) + $monto;
    }
}
fclose($fp);

echo "\nExcel Drilldown DEVOLUCION 2026-01:\n";
echo "  Total Monto: " . number_format($excelDevMonto, 2) . "\n";
echo "  Total Filas: " . $excelDevFilas . "\n";

echo "\nComparación por Nota de Crédito (Excel vs PG):\n";
foreach ($montoPorNotaExcel as $sn => $montoEx) {
    $parts = explode('-', $sn);
    $serie = $parts[0] ?? '';
    $num = intval($parts[1] ?? 0);
    $pgMatch = $pgNotasDev->first(fn($p) => trim($p->serie) == $serie && intval(trim($p->numero)) == $num);
    $pgMonto = $pgMatch ? $pgMatch->monto_nota : 0;
    $diferencia = $montoEx - $pgMonto;
    $factor = $pgMonto > 0 ? round($montoEx / $pgMonto, 2) : 1;
    if ($diferencia > 0) {
        echo "  SN: $sn | Excel: " . number_format($montoEx, 2) . " | PG: " . number_format($pgMonto, 2) . " | Inflado: " . number_format($diferencia, 2) . " (x$factor)\n";
    }
}
