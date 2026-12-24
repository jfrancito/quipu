<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$pgRows = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026 AND EXTRACT(MONTH FROM fecha) = 1")
    ->get();
echo "Total rows in PG for 2026-01: " . $pgRows->count() . "\n";

// Count distinct docformal or serie-numero in PG
$distinctDocformal = $pgRows->pluck('docformal')->filter()->unique()->count();
$distinctSn = $pgRows->map(fn($r) => trim($r->serie).'-'.trim($r->numero))->unique()->count();
echo "Distinct docformal in PG 2026-01: $distinctDocformal\n";
echo "Distinct serie-numero in PG 2026-01: $distinctSn\n";

// Now check drilldown CSV
$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
fgetcsv($fp);
fgetcsv($fp);
fgetcsv($fp); // header
$excelRows = [];
while (($row = fgetcsv($fp)) !== false) {
    if (count($row) < 5) continue;
    $excelRows[] = [
        'sn' => trim($row[6]),
        'doc' => trim($row[8]),
        'prod' => trim($row[16]),
        'cant' => trim($row[17]),
        'monto' => trim($row[19])
    ];
}
fclose($fp);
echo "Total data rows in Excel drilldown: " . count($excelRows) . "\n";

$excelDistinctDoc = collect($excelRows)->pluck('doc')->filter()->unique()->count();
$excelDistinctSn = collect($excelRows)->pluck('sn')->filter()->unique()->count();
echo "Distinct doc in Excel drilldown: $excelDistinctDoc\n";
echo "Distinct sn in Excel drilldown: $excelDistinctSn\n";

// Let's check how many rows are in Excel drilldown per SN:
$countsBySnExcel = collect($excelRows)->groupBy('sn')->map->count();
$countsBySnPg = $pgRows->groupBy(fn($r) => trim($r->serie).'-'.str_pad(trim($r->numero), 10, '0', STR_PAD_LEFT))->map->count();

echo "\n--- SN with multiple rows in Excel drilldown vs PG ---\n";
foreach ($countsBySnExcel as $sn => $cnt) {
    $pgCnt = $countsBySnPg[$sn] ?? 0;
    if ($cnt > 1 || $pgCnt > 1 || $cnt != $pgCnt) {
        echo "SN: $sn | Excel rows: $cnt | PG rows: $pgCnt\n";
    }
}
