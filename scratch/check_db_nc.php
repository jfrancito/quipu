<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "--- TOTAL ROWS IN nota_credito_arroz ---\n";
$total = DB::table('nota_credito_arroz')->count();
echo "Total rows: $total\n";

echo "\n--- DISTRIBUTION BY YEAR AND MONTH (COUNT) ---\n";
$rows = DB::table('nota_credito_arroz')
    ->selectRaw("EXTRACT(YEAR FROM fecha)::int as anio, EXTRACT(MONTH FROM fecha)::int as mes, COUNT(*) as cant, estado_doc_ctble")
    ->groupByRaw("EXTRACT(YEAR FROM fecha)::int, EXTRACT(MONTH FROM fecha)::int, estado_doc_ctble")
    ->orderBy('anio')
    ->orderBy('mes')
    ->orderBy('estado_doc_ctble')
    ->get();

foreach ($rows as $r) {
    echo "Anio: {$r->anio} | Mes: {$r->mes} | Estado: '{$r->estado_doc_ctble}' | Cant: {$r->cant}\n";
}

echo "\n--- SAMPLE ROWS FOR 2026 MES 1 ---\n";
$sample = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026 AND EXTRACT(MONTH FROM fecha) = 1")
    ->limit(10)
    ->get();
foreach ($sample as $s) {
    echo json_encode($s) . "\n";
}
