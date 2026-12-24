<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

header('Content-Type: application/json');

try {
    $controller = new \App\Http\Controllers\RendimientoUnionController();
    $req = new \Illuminate\Http\Request();
    $req->merge(['anio' => '2026']);
    $res = json_decode($controller->actionAjaxFiltrosDependientes($req)->getContent(), true);

    echo json_encode([
        'meses_2026' => $res['meses'] ?? [],
        'last_mes_2026' => end($res['meses'])
    ], JSON_PRETTY_PRINT);

} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
