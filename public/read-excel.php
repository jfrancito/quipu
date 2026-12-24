<?php
header('Content-Type: application/json; charset=utf-8');
set_time_limit(30);
ini_set('memory_limit', '256M');

$xlsxPath = __DIR__ . '/../archivos_temp/prueba_produccion.xlsx';

// Indices and their car names (from the previous run)
$stringMap = [
    '5' => 'NRO_CARRO', '33' => 'Total general', '43' => 'Valores',
    '44' => 'T Peso U 01', '45' => 'T Result U', '46' => 'R Union Cal',
    '48' => 'RENDIMIETO CONSOLIDADO DE UNION',
    '190341' => 'BUS0038-C26', '190342' => 'BUS0039-C26', '190343' => 'BUS0040-C26',
    '190344' => 'BUS0042-C26', '190345' => 'BUS0044-C26', '190346' => 'BUS0045-C26',
    '190347' => 'BUS0046-C26', '190348' => 'BUS0047-C26', '190349' => 'BUS0048-C26',
    '190350' => 'BUS0049-C26', '190351' => 'BUS0050-C26', '190352' => 'BUS0051-C26',
    '190353' => 'CU0038-C26', '190354' => 'CU0060-C26', '190355' => 'CU0062-C26',
    '190356' => 'CU0063-C26', '190357' => 'CU0064-C26', '190358' => 'CU0065-C26',
    '190359' => 'CU0066-C26', '190360' => 'CU0067-C26', '190361' => 'CU0068-C26',
    '190362' => 'CU0069-C26', '190363' => 'CU0070-C26', '190364' => 'CU0072-C26',
    '190365' => 'CU0073-C26', '190366' => 'RUI0011-C26', '190367' => 'RUI0017-C26',
    '190368' => 'RUI0018-C26', '190369' => 'RUI0019-C26', '190370' => 'RUI0020-C26',
    '190439' => 'CU0074-C26', '190561' => 'BUS0052-C26', '190648' => 'RUI0021-C26',
    '191010' => 'BUS0053-C26', '191011' => 'BUS0054-C26', '191012' => 'BUS0055-C26',
    '191013' => 'CU0075-C26', '191014' => 'CU0076-C26', '191189' => 'RUI0022-C26'
];

try {
    $zip = new ZipArchive();
    if ($zip->open($xlsxPath) !== true) throw new Exception('Cannot open file');

    // Get sheet mapping
    $workbookXml = $zip->getFromName('xl/workbook.xml');
    $wbDoc = simplexml_load_string($workbookXml);
    $wbDoc->registerXPathNamespace('ns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    $sheets = $wbDoc->xpath('//ns:sheet');
    $sheetRIds = [];
    foreach ($sheets as $s) {
        $attrs = $s->attributes();
        $rAttrs = $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $sheetRIds[(string)$attrs['name']] = (string)$rAttrs['id'];
    }
    $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
    $relsDoc = simplexml_load_string($relsXml);
    $relsDoc->registerXPathNamespace('r', 'http://schemas.openxmlformats.org/package/2006/relationships');
    $rels = $relsDoc->xpath('//r:Relationship');
    $relMap = [];
    foreach ($rels as $rel) { $a = $rel->attributes(); $relMap[(string)$a['Id']] = (string)$a['Target']; }

    $rId = $sheetRIds['RendimientoUnion'] ?? null;
    $target = $relMap[$rId];
    if (!str_starts_with($target, 'worksheets/')) $target = 'worksheets/' . basename($target);
    $sheetXml = $zip->getFromName('xl/' . $target);
    $zip->close();

    // Parse cells using regex on raw XML
    preg_match_all('/<row[^>]+r="(\d+)"[^\/][^>]*>(.*?)<\/row>/s', $sheetXml, $rowMatches, PREG_SET_ORDER);

    $headers = [];
    $data = [];
    foreach ($rowMatches as $rm) {
        $rowNum = (int)$rm[1];
        $rowContent = $rm[2];
        // Extract cells
        preg_match_all('/<c r="([A-Z]+)\d+"([^>]*)>(.*?)<\/c>/s', $rowContent, $cellMatches, PREG_SET_ORDER);
        $rowData = [];
        foreach ($cellMatches as $cm) {
            $col = $cm[1];
            $attrs = $cm[2];
            $inner = $cm[3];
            $type = '';
            if (preg_match('/t="([^"]*)"/', $attrs, $tm)) $type = $tm[1];
            $val = '';
            if (preg_match('/<v>(.*?)<\/v>/s', $inner, $vm)) $val = $vm[1];
            if ($type === 's') $val = $stringMap[$val] ?? "str_$val";
            $rowData[$col] = $val;
        }
        if ($rowNum === 10) {
            $headers = $rowData;
        } else if ($rowNum > 10) {
            $data[] = ['row' => $rowNum, 'cells' => $rowData];
        }
    }

    // Build table using headers
    $table = [];
    foreach ($data as $row) {
        $entry = [];
        foreach ($headers as $col => $hdr) {
            $entry[$hdr] = $row['cells'][$col] ?? '';
        }
        // Also include NRO_CARRO from col A (overrides header mapping)
        if (isset($row['cells']['A'])) {
            $entry['NRO_CARRO'] = $row['cells']['A'];
        }
        // Only include rows with carro data (not empty)
        if (!empty($entry['NRO_CARRO'])) {
            $table[] = $entry;
        }
    }

    echo json_encode(['headers' => $headers, 'data' => $table], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
