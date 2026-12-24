<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "--- BUSCANDO F085-00000055 EN nota_credito_arroz ---\n";
$rows = DB::table('nota_credito_arroz')
    ->where('docformal', 'like', '%F085-00000055%')
    ->orWhere('serie', 'like', '%F085%')
    ->get();

foreach ($rows as $r) {
    echo "ID: {$r->id_nota_credito} | Fecha: '{$r->fecha}' | Serie: '{$r->serie}' | Num: '{$r->numero}' | DocFormal: '{$r->docformal}' | Cliente: '{$r->cliente}' | Monto: {$r->monto}\n";
}

echo "\n--- BUSCANDO CANDY MARKET CAMPOY S.R.L. EN nota_credito_arroz ---\n";
$rows2 = DB::table('nota_credito_arroz')
    ->where('cliente', 'like', '%CANDY MARKET%')
    ->get();

foreach ($rows2 as $r) {
    echo "ID: {$r->id_nota_credito} | Fecha: '{$r->fecha}' | Serie: '{$r->serie}' | Num: '{$r->numero}' | DocFormal: '{$r->docformal}' | Monto: {$r->monto}\n";
}
