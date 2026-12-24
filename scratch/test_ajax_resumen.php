<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$request = Illuminate\Http\Request::create('/ajax-listado-resumen-general-nc', 'POST', [
    'anio' => '2026',
    'mes' => '9',
    'canal' => '',
    'empresa' => '',
    'estado_doc' => ''
]);

$controller = new App\Http\Controllers\ResumenGeneralNcController();
$response = $controller->actionAjaxListarResumenGeneralNc($request);
$data = json_decode($response->getContent(), true);

echo "Success: " . ($data['success'] ? 'true' : 'false') . "\n";
echo "Meses en T1: " . implode(', ', $data['mesesT1'] ?? []) . "\n";
echo "CantEmision rows: " . count($data['cantEmision'] ?? []) . "\n";

echo "Muestra CantEmision:\n";
foreach (array_slice($data['cantEmision'] ?? [], 0, 10) as $row) {
    echo "  Estado: {$row['estado_doc_ctble']} | Mes: {$row['mes']} | Cant: {$row['cantidad']}\n";
}
