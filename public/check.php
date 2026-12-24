<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$row = Illuminate\Support\Facades\DB::table('acopio_arroz_raw')
    ->where('peso_seco_kg', '>', 0)
    ->first();

header('Content-Type: application/json');
echo json_encode($row, JSON_PRETTY_PRINT);
