<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$sumPg = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026 AND EXTRACT(MONTH FROM fecha) = 1")
    ->where('serie', 'F003')
    ->where('numero', '1690')
    ->sum('monto');

echo "Suma monto F003-1690 en PostgreSQL: $sumPg\n";

// En drilldown CSV
$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
fgetcsv($fp);
fgetcsv($fp);
fgetcsv($fp);

$sumExcel = 0;
while (($row = fgetcsv($fp)) !== false) {
    if (count($row) < 5) continue;
    if (trim($row[6]) === 'F003-0000001690') {
        $sumExcel += floatval($row[19]);
    }
}
fclose($fp);
echo "Suma monto F003-1690 en Excel drilldown: $sumExcel\n";
echo "Ratio Excel / PG: " . ($sumExcel / ($sumPg ?: 1)) . "\n";
