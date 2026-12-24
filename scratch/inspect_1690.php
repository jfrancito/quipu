<?php
$csvFile = __DIR__ . '/drilldown_mes1_excel.csv';
$fp = fopen($csvFile, 'r');
fgetcsv($fp);
fgetcsv($fp);
fgetcsv($fp);

$rows1690 = [];
while (($row = fgetcsv($fp)) !== false) {
    if (count($row) < 5) continue;
    if (trim($row[6]) === 'F003-0000001690') {
        $rows1690[] = [
            'sn' => $row[6],
            'doc' => $row[8],
            'prod' => $row[16],
            'cant' => $row[17],
            'monto' => $row[19],
            'motivo2' => $row[25] ?? '',
            'tipodoc' => $row[26] ?? ''
        ];
    }
}
fclose($fp);

echo "Rows for F003-0000001690 in Excel drilldown: " . count($rows1690) . "\n";
foreach ($rows1690 as $i => $r) {
    echo "Row $i: Prod: {$r['prod']} | Cant: {$r['cant']} | Monto: {$r['monto']} | Motivo2: {$r['motivo2']} | TipoDoc: {$r['tipodoc']}\n";
}
