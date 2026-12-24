<?php
header('Content-Type: text/plain; charset=utf-8');

$xlsxPath = __DIR__ . '/../archivos_temp/prueba_produccion.xlsx';

try {
    $zip = new ZipArchive();
    if ($zip->open($xlsxPath) !== true) throw new Exception('Cannot open file');

    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        if (strpos($name, 'item') !== false || strpos($name, 'pivot') !== false || strpos($name, 'model') !== false || strpos($name, 'dataModel') !== false || strpos($name, 'customData') !== false) {
            echo "File: $name\n";
            if (strpos($name, '.xml') !== false) {
                $content = $zip->getFromIndex($i);
                if (preg_match_all('/<m:measure[^>]*name="([^"]+)"[^>]*>(.*?)<\/m:measure>/s', $content, $matches, PREG_SET_ORDER)) {
                    foreach ($matches as $m) {
                        echo "  Measure: {$m[1]}\n  Content: {$m[2]}\n";
                    }
                }
                if (preg_match_all('/(T Result U|T Peso U 01|R Union Cal|CarrosUnion|CarroUnion)/i', $content, $m)) {
                    echo "  Matches found in $name\n";
                }
            }
        }
    }
    
    // Check item1.xml or binary data model if exists
    $dataModel = $zip->getFromName('xl/model/item1.xml');
    if ($dataModel) {
        echo "\n--- item1.xml ---\n";
        echo substr($dataModel, 0, 4000) . "\n";
    }

    $zip->close();
} catch (\Exception $e) {
    echo 'Error: ' . $e->getMessage();
}
