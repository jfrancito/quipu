<?php
header('Content-Type: text/plain; charset=utf-8');

$xlsxPath = __DIR__ . '/../archivos_temp/prueba_produccion.xlsx';

try {
    $zip = new ZipArchive();
    if ($zip->open($xlsxPath) !== true) throw new Exception('Cannot open file');

    echo "--- pivotTable4.xml ---\n";
    echo $zip->getFromName('xl/pivotTables/pivotTable4.xml') . "\n\n";

    echo "--- pivotCacheDefinition4.xml ---\n";
    echo $zip->getFromName('xl/pivotCache/pivotCacheDefinition4.xml') . "\n\n";

    $zip->close();
} catch (\Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
