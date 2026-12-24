<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$obj = new class { use App\Traits\VentaCostoTraits; };

$d1 = $obj->precioPromedioData(['anio' => ['2026'], 'tipo_cliente' => ['TERCERO']]);
foreach ($d1['porSubFamilia'] as $r) {
    if ($r->tipo_mercado == 'TRADICIONAL' && $r->sub_familia == 'ARROZ NACIONAL' && $r->mes == 1) {
        echo "Con TERCERO: " . round($r->total_50kg > 0 ? $r->total_venta / $r->total_50kg : 0, 2) . "\n";
    }
}

$d2 = $obj->precioPromedioData(['anio' => ['2026']]);
foreach ($d2['porSubFamilia'] as $r) {
    if ($r->tipo_mercado == 'TRADICIONAL' && $r->sub_familia == 'ARROZ NACIONAL' && $r->mes == 1) {
        echo "Con TODOS (sin filtro tipo_cliente): " . round($r->total_50kg > 0 ? $r->total_venta / $r->total_50kg : 0, 2) . "\n";
    }
}
