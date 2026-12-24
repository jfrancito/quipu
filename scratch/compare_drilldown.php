<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
$header = fgetcsv($fp);
echo "CSV Header: " . implode(" | ", $header) . "\n";

$excelRows = [];
while (($row = fgetcsv($fp)) !== false) {
    if (count($row) < 3) continue;
    $data = array_combine($header, $row);
    $excelRows[] = $data;
}
fclose($fp);

echo "Total rows in Excel drilldown: " . count($excelRows) . "\n";

// Let's inspect unique Source.Name, FECHA range, etc.
$sources = [];
$fechas = [];
$empresas = [];
$seriesNums = [];
foreach ($excelRows as $r) {
    $src = $r['Source.Name'] ?? ($r['DatosNotaCredito.Source.Name'] ?? 'unknown');
    $sources[$src] = ($sources[$src] ?? 0) + 1;
    
    $f = $r['FECHA'] ?? ($r['DatosNotaCredito.FECHA'] ?? '');
    $fechas[$f] = ($fechas[$f] ?? 0) + 1;

    $emp = $r['EMPRESA'] ?? ($r['DatosNotaCredito.EMPRESA'] ?? '');
    $empresas[$emp] = ($empresas[$emp] ?? 0) + 1;

    $sn = $r['SERIE NUMERO'] ?? ($r['DatosNotaCredito.SERIE NUMERO'] ?? '');
    $seriesNums[$sn] = ($seriesNums[$sn] ?? 0) + 1;
}

echo "\n--- BY Source.Name IN EXCEL DRILLDOWN ---\n";
print_r($sources);

echo "\n--- BY EMPRESA IN EXCEL DRILLDOWN ---\n";
print_r($empresas);

echo "\n--- FIRST 5 ROWS IN EXCEL DRILLDOWN ---\n";
for ($i = 0; $i < min(5, count($excelRows)); $i++) {
    print_r($excelRows[$i]);
}

// Now compare with PostgreSQL nota_credito_arroz in 2026-01
$dbRows = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026 AND EXTRACT(MONTH FROM fecha) = 1")
    ->get();
echo "\nTotal rows in PG for 2026-01: " . $dbRows->count() . "\n";

$dbSeries = [];
foreach ($dbRows as $dr) {
    $sn = trim($dr->serie) . '-' . trim($dr->numero);
    $dbSeries[$sn] = ($dbSeries[$sn] ?? 0) + 1;
}

// Find rows in Excel that are NOT in PG
$notInPg = [];
foreach ($excelRows as $r) {
    $sn = trim($r['SERIE NUMERO'] ?? ($r['DatosNotaCredito.SERIE NUMERO'] ?? ''));
    if (!isset($dbSeries[$sn])) {
        $notInPg[] = $r;
    }
}
echo "\nRows in Excel but NOT in PG for 2026-01: " . count($notInPg) . "\n";
if (!empty($notInPg)) {
    echo "Sample not in PG:\n";
    for ($i = 0; $i < min(10, count($notInPg)); $i++) {
        $row = $notInPg[$i];
        echo "Source: " . ($row['Source.Name'] ?? '') . " | Fecha: " . ($row['FECHA'] ?? '') . " | SerieNum: " . ($row['SERIE NUMERO'] ?? '') . " | Cliente: " . ($row['CLIENTE'] ?? '') . " | Producto: " . ($row['PRODUCTO'] ?? '') . "\n";
    }
}
