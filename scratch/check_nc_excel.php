<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\IOFactory;

$file = 'c:\\laragon\\www\\bi\\archivos_temp\\Notas de Credito V02.xlsx';
echo "Loading $file...\n";
$reader = IOFactory::createReaderForFile($file);
$reader->setReadDataOnly(true);
$wb = $reader->load($file);

echo "Sheets in workbook:\n";
foreach ($wb->getSheetNames() as $sheetName) {
    echo "- $sheetName\n";
}

$ws = $wb->getSheetByName('Resumen General');
if (!$ws) {
    echo "Sheet 'Resumen General' not found!\n";
    exit;
}

echo "\n--- DUMPING 'Resumen General' (Rows 1 to 40, Cols A to N) ---\n";
for ($r = 1; $r <= 35; $r++) {
    $rowVals = [];
    for ($c = 1; $c <= 16; $c++) {
        $val = $ws->getCell([$c, $r])->getValue();
        $formatted = $ws->getCell([$c, $r])->getFormattedValue();
        if ($val !== null && $val !== '') {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $rowVals[] = "[$colLetter$r]: $formatted (raw: $val)";
        }
    }
    if (!empty($rowVals)) {
        echo "Row $r: " . implode(" | ", $rowVals) . "\n";
    }
}
