<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Http\Controllers\PrecioPromedioController;
use Illuminate\Http\Request;

$c = new PrecioPromedioController();
$req = new Request([
    'anio' => ['2026'],
    'tipo_cliente' => ['TERCERO']
]);

$res = $c->actionAjaxListarPrecioPromedio($req);
$reportData = $res->getData(true);
$subFamData = $reportData['porSubFamilia'];
$allowedSubFams = ['ARROZ NACIONAL', 'EMBOLSADO'];
$mode = 'neto'; // user screenshot is "PRECIO NETO POR SACO 50KG"
$months = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12];

$filtered = array_filter($subFamData, function($d) use ($allowedSubFams) {
    return in_array(trim(strtoupper($d['sub_familia'] ?? '')), $allowedSubFams);
});

echo "Filtered count: " . count($filtered) . "\n";

$grouped = [];
$mercadoTotals = [];
$grandTotals = ['months' => [], 'totalVol' => 0, 'totalVal' => 0];
foreach ($months as $m) {
    $grandTotals['months'][$m] = ['vol' => 0, 'val' => 0];
}

foreach ($filtered as $row) {
    $tm = $row['tipo_mercado'] ?? 'TRADICIONAL';
    $sf = $row['sub_familia'];
    $mes = intval($row['mes']);
    $vol = floatval($row['total_50kg']) ?: 0;
    $val = $mode === 'neto' ? (floatval($row['total_venta_neta']) ?: 0) : (floatval($row['total_venta']) ?: 0);

    if (!isset($grouped[$tm])) $grouped[$tm] = [];
    if (!isset($grouped[$tm][$sf])) $grouped[$tm][$sf] = ['months' => [], 'totalVol' => 0, 'totalVal' => 0];
    if (!isset($grouped[$tm][$sf]['months'][$mes])) $grouped[$tm][$sf]['months'][$mes] = ['vol' => 0, 'val' => 0];

    $grouped[$tm][$sf]['months'][$mes]['vol'] += $vol;
    $grouped[$tm][$sf]['months'][$mes]['val'] += $val;
    $grouped[$tm][$sf]['totalVol'] += $vol;
    $grouped[$tm][$sf]['totalVal'] += $val;

    if (!isset($mercadoTotals[$tm])) {
        $mercadoTotals[$tm] = ['months' => [], 'totalVol' => 0, 'totalVal' => 0];
        foreach ($months as $m) {
            $mercadoTotals[$tm]['months'][$m] = ['vol' => 0, 'val' => 0];
        }
    }
    $mercadoTotals[$tm]['months'][$mes]['vol'] += $vol;
    $mercadoTotals[$tm]['months'][$mes]['val'] += $val;
    $mercadoTotals[$tm]['totalVol'] += $vol;
    $mercadoTotals[$tm]['totalVal'] += $val;

    $grandTotals['months'][$mes]['vol'] += $vol;
    $grandTotals['months'][$mes]['val'] += $val;
    $grandTotals['totalVol'] += $vol;
    $grandTotals['totalVal'] += $val;
}

echo "Grouped keys: " . implode(', ', array_keys($grouped)) . "\n";
foreach ($grouped as $tm => $sfs) {
    echo "  TM {$tm} sfs: " . implode(', ', array_keys($sfs)) . "\n";
}

$tbodyHtml = '';
ksort($grouped);
foreach ($grouped as $tm => $sfs) {
    ksort($sfs);
    $sfKeys = array_keys($sfs);
    $idx = 0;
    foreach ($sfKeys as $sf) {
        $item = $sfs[$sf];
        $avgTotal = $item['totalVol'] > 0 ? $item['totalVal'] / $item['totalVol'] : 0;
        $rowHtml = "<tr>";
        if ($idx === 0) {
            $rowspan = count($sfKeys) + 1;
            $rowHtml .= "<td rowspan=\"{$rowspan}\">{$tm}</td>";
        }
        $rowHtml .= "<td>{$sf}</td>";
        foreach ($months as $m) {
            $mData = $item['months'][$m] ?? null;
            $price = ($mData && $mData['vol'] > 0) ? $mData['val'] / $mData['vol'] : null;
            $rowHtml .= "<td>" . ($price !== null ? round($price, 2) : '-') . "</td>";
        }
        $rowHtml .= "<td>" . round($avgTotal, 2) . "</td>";
        $rowHtml .= "</tr>\n";
        $tbodyHtml .= $rowHtml;
        $idx++;
    }
}
echo "\nSample HTML for rows:\n" . $tbodyHtml;
