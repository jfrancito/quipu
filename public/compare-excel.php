<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = Illuminate\Http\Request::capture());

header('Content-Type: application/json; charset=utf-8');

try {
    $excelData = [
        'BUS0038-C26' => ['t_peso_u_01' => 1046589.00, 't_result_u' => 830197.00],
        'BUS0039-C26' => ['t_peso_u_01' => 1244398.89, 't_result_u' => 990371.00],
        'BUS0040-C26' => ['t_peso_u_01' => 802141.97, 't_result_u' => 636686.00],
        'BUS0042-C26' => ['t_peso_u_01' => 835202.11, 't_result_u' => 660910.00],
        'BUS0044-C26' => ['t_peso_u_01' => 179683.93, 't_result_u' => 142094.00],
        'BUS0045-C26' => ['t_peso_u_01' => 183998.35, 't_result_u' => 146810.00],
        'BUS0046-C26' => ['t_peso_u_01' => 177846.98, 't_result_u' => 140840.00],
        'BUS0047-C26' => ['t_peso_u_01' => 235095.76, 't_result_u' => 183784.00],
        'BUS0048-C26' => ['t_peso_u_01' => 172763.75, 't_result_u' => 135110.00],
        'BUS0049-C26' => ['t_peso_u_01' => 435522.78, 't_result_u' => 346742.00],
        'BUS0050-C26' => ['t_peso_u_01' => 259725.04, 't_result_u' => 203980.00],
        'BUS0051-C26' => ['t_peso_u_01' => 534252.01, 't_result_u' => 434235.00],
        'BUS0052-C26' => ['t_peso_u_01' => 1142125.84, 't_result_u' => 899545.00],
        'BUS0053-C26' => ['t_peso_u_01' => 268133.26, 't_result_u' => 217396.00],
        'BUS0054-C26' => ['t_peso_u_01' => 63980.31, 't_result_u' => 50650.00],
        'BUS0055-C26' => ['t_peso_u_01' => 128257.59, 't_result_u' => 101092.00],
        'CU0038-C26' => ['t_peso_u_01' => 932818.00, 't_result_u' => 748410.00],
        'CU0060-C26' => ['t_peso_u_01' => 305403.65, 't_result_u' => 247060.00],
        'CU0062-C26' => ['t_peso_u_01' => 127496.90, 't_result_u' => 101880.00],
        'CU0063-C26' => ['t_peso_u_01' => 202039.90, 't_result_u' => 162330.00],
        'CU0064-C26' => ['t_peso_u_01' => 54212.83, 't_result_u' => 43620.00],
        'CU0065-C26' => ['t_peso_u_01' => 187728.57, 't_result_u' => 150770.00],
        'CU0066-C26' => ['t_peso_u_01' => 173504.37, 't_result_u' => 140950.00],
        'CU0067-C26' => ['t_peso_u_01' => 268862.97, 't_result_u' => 218550.00],
        'CU0068-C26' => ['t_peso_u_01' => 69511.80, 't_result_u' => 55680.00],
        'CU0069-C26' => ['t_peso_u_01' => 226277.65, 't_result_u' => 178470.00],
        'CU0070-C26' => ['t_peso_u_01' => 87407.89, 't_result_u' => 71200.00],
        'CU0072-C26' => ['t_peso_u_01' => 252330.13, 't_result_u' => 205160.00],
        'CU0073-C26' => ['t_peso_u_01' => 252012.49, 't_result_u' => 195460.00],
        'CU0074-C26' => ['t_peso_u_01' => 174264.16, 't_result_u' => 140160.00],
        'CU0075-C26' => ['t_peso_u_01' => 258145.64, 't_result_u' => 214240.00],
        'CU0076-C26' => ['t_peso_u_01' => 258682.17, 't_result_u' => 202980.00],
        'RUI0011-C26' => ['t_peso_u_01' => 1880593.67, 't_result_u' => 1484040.00],
        'RUI0017-C26' => ['t_peso_u_01' => 156306.22, 't_result_u' => 123060.00],
        'RUI0018-C26' => ['t_peso_u_01' => 89118.66, 't_result_u' => 70510.00],
        'RUI0019-C26' => ['t_peso_u_01' => 196110.58, 't_result_u' => 154730.00],
        'RUI0020-C26' => ['t_peso_u_01' => 197254.57, 't_result_u' => 156030.00],
        'RUI0021-C26' => ['t_peso_u_01' => 424915.20, 't_result_u' => 332940.00],
        'RUI0022-C26' => ['t_peso_u_01' => 113201.54, 't_result_u' => 90500.00],
    ];

    $controller = new \App\Http\Controllers\RendimientoUnionController();
    $req = new \Illuminate\Http\Request();
    $req->merge(['anio' => '2026']);
    $resRaw = json_decode($controller->actionAjaxListadoRendimientoUnion($req)->getContent(), true);
    $ourData = [];
    foreach ($resRaw['data'] ?? [] as $row) {
        $ourData[$row['nro_carro']] = $row;
    }

    $diffs = [];
    $oks = [];
    foreach ($excelData as $carro => $excel) {
        $ours = $ourData[$carro] ?? null;
        $diff_peso = $ours ? round(floatval($ours['t_peso_u_01'] ?? 0) - $excel['t_peso_u_01'], 2) : null;
        $diff_result = $ours ? round(floatval($ours['t_result_u'] ?? 0) - $excel['t_result_u'], 2) : null;
        $row = [
            'carro' => $carro,
            'excel_t_peso_u_01' => $excel['t_peso_u_01'],
            'our_t_peso_u_01' => $ours['t_peso_u_01'] ?? 'MISSING',
            'diff_peso' => $diff_peso,
            'excel_t_result_u' => $excel['t_result_u'],
            'our_t_result_u' => $ours['t_result_u'] ?? 'MISSING',
            'diff_result' => $diff_result,
        ];
        if ($diff_peso !== 0 || $diff_result !== 0) {
            $diffs[] = $row;
        } else {
            $oks[] = $carro;
        }
    }

    echo json_encode([
        'ok_count' => count($oks),
        'diff_count' => count($diffs),
        'diffs' => $diffs,
        'ok_carros' => $oks
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
