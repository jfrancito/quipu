<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle($request = Illuminate\Http\Request::capture());

header('Content-Type: application/json; charset=utf-8');

try {
    $carrosList = ['BUS0124-C25', 'CU0153-C25', 'CU0167-C25', 'CU0172-C25', 'RUS0003-C25'];

    $controller = new \App\Http\Controllers\RendimientoUnionController();

    // 2025 report
    $req2025 = new \Illuminate\Http\Request();
    $req2025->merge(['anio' => '2025']);
    $rep2025 = json_decode($controller->actionAjaxListadoRendimientoUnion($req2025)->getContent(), true);

    $found2025 = array_values(array_filter($rep2025['data'] ?? [], fn($r) => in_array($r['nro_carro'], $carrosList)));

    // 2026 report
    $req2026 = new \Illuminate\Http\Request();
    $req2026->merge(['anio' => '2026']);
    $rep2026 = json_decode($controller->actionAjaxListadoRendimientoUnion($req2026)->getContent(), true);

    $found2026 = array_values(array_filter($rep2026['data'] ?? [], fn($r) => in_array($r['nro_carro'], $carrosList)));

    echo json_encode([
        '2025_report_count_for_these_5' => count($found2025),
        '2025_report_data' => $found2025,
        '2026_report_count_for_these_5' => count($found2026),
        '2026_report_data' => $found2026,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
