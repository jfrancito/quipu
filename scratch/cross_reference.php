<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
fgetcsv($fp); // title
fgetcsv($fp); // header

$excelKeys = [];
$excelRows = [];
while (($row = fgetcsv($fp)) !== false) {
    if (count($row) < 5) continue;
    $fecha = trim($row[3]);
    $sn = trim($row[6]);
    $doc = trim($row[8]);
    $cli = trim($row[9]);
    $prod = trim($row[17]);
    $monto = trim($row[20]);
    $key = "$fecha|$sn|$doc|$prod|$monto";
    $excelKeys[$key] = ($excelKeys[$key] ?? 0) + 1;
    $excelRows[] = [
        'fecha' => $fecha,
        'sn' => $sn,
        'doc' => $doc,
        'cli' => $cli,
        'prod' => $prod,
        'monto' => $monto,
        'full' => $row
    ];
}
fclose($fp);

echo "Total Excel rows: " . count($excelRows) . "\n";

// Now load all 2026-01 from PG
$pgRows = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026 AND EXTRACT(MONTH FROM fecha) = 1")
    ->get();
echo "Total PG 2026-01 rows: " . $pgRows->count() . "\n";

// Also check ALL 2026 from PG
$pgAll2026 = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026")
    ->get();
echo "Total PG 2026 all months: " . $pgAll2026->count() . "\n";

// Let's check where the Excel rows are in PG!
$foundInPgMes1 = 0;
$foundInPgOtherMes = [];
$notFoundInPgAtAll = [];

foreach ($excelRows as $er) {
    $parsedDate = null;
    $parts = explode('/', $er['fecha']);
    if (count($parts) === 3) {
        $parsedDate = sprintf('%04d-%02d-%02d', $parts[2], $parts[0], $parts[1]);
    }
    
    // Find in PG by sn or doc or client/monto
    $match = $pgAll2026->first(function ($item) use ($er) {
        $itemSn = trim($item->serie) . '-' . str_pad(trim($item->numero), 10, '0', STR_PAD_LEFT);
        $itemSnShort = trim($item->serie) . '-' . trim($item->numero);
        $sn = trim($er['sn']);
        return ($itemSn === $sn || $itemSnShort === $sn || (!empty($item->docformal) && $item->docformal === $er['doc']));
    });

    if ($match) {
        $mes = (int)date('n', strtotime($match->fecha));
        if ($mes == 1) {
            $foundInPgMes1++;
        } else {
            $foundInPgOtherMes[$mes] = ($foundInPgOtherMes[$mes] ?? 0) + 1;
        }
    } else {
        $notFoundInPgAtAll[] = $er;
    }
}

echo "Found in PG Mes 1: $foundInPgMes1\n";
echo "Found in PG Other Months:\n";
print_r($foundInPgOtherMes);
echo "Not found in PG 2026 at all: " . count($notFoundInPgAtAll) . "\n";

if (!empty($notFoundInPgAtAll)) {
    echo "\nSample not found in PG 2026 at all (first 5):\n";
    for ($i = 0; $i < min(5, count($notFoundInPgAtAll)); $i++) {
        print_r($notFoundInPgAtAll[$i]);
    }
}
