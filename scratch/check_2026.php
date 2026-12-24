<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$rows = DB::table('nota_credito_arroz')
    ->whereRaw("EXTRACT(YEAR FROM fecha) = 2026")
    ->selectRaw("EXTRACT(MONTH FROM fecha)::int as mes, estado_doc_ctble, COUNT(*) as cant, SUM(monto) as monto")
    ->groupByRaw("EXTRACT(MONTH FROM fecha)::int, estado_doc_ctble")
    ->orderBy('mes')
    ->orderBy('estado_doc_ctble')
    ->get();

echo "--- 2026 EN nota_credito_arroz ---\n";
$monthTotals = [];
foreach ($rows as $r) {
    echo "Mes: {$r->mes} | Estado: '{$r->estado_doc_ctble}' | Cant: {$r->cant} | Monto: {$r->monto}\n";
    $monthTotals[$r->mes] = ($monthTotals[$r->mes] ?? 0) + $r->cant;
}

echo "\n--- TOTALES POR MES 2026 ---\n";
foreach ($monthTotals as $m => $tot) {
    echo "Mes $m Total Cant: $tot\n";
}
