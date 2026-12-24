<?php
$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
$row1 = fgetcsv($fp); // title row
$row2 = fgetcsv($fp); // header row

echo "Headers:\n";
foreach ($row2 as $idx => $col) {
    echo "[$idx] $col\n";
}

echo "\n--- First 10 data rows ---\n";
for ($i = 0; $i < 10; $i++) {
    $row = fgetcsv($fp);
    if (!$row) break;
    $fecha = $row[3] ?? '';
    $serieNum = $row[6] ?? '';
    $estado = $row[7] ?? '';
    $docformal = $row[8] ?? '';
    $cliente = trim($row[9] ?? '');
    $producto = $row[16] ?? '';
    $monto = $row[19] ?? '';
    echo "Row $i: Fecha: '$fecha' | SerieNum: '$serieNum' | DocFormal: '$docformal' | Estado: '$estado' | Cliente: '$cliente' | Prod: '$producto' | Monto: $monto\n";
}
fclose($fp);
