<?php
require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);

$response = $kernel->handle(
    $request = Illuminate\Http\Request::create('/up', 'GET')
);

$output = "";
try {
    $output .= "1. Column Types for produccion_raw:\n";
    $columns = \Illuminate\Support\Facades\DB::select("
        SELECT column_name, data_type, character_maximum_length 
        FROM information_schema.columns 
        WHERE table_name = 'produccion_raw'
    ");
    foreach ($columns as $c) {
        $output .= "{$c->column_name}: {$c->data_type} (" . ($c->character_maximum_length ?? 'N/A') . ")\n";
    }

    $output .= "\n2. Testing MAX(fecha) query:\n";
    $maxFecha = \Illuminate\Support\Facades\DB::table('produccion_raw')->max('fecha');
    $output .= "max(fecha) = $maxFecha\n";

} catch (\Throwable $e) {
    $output .= "ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}

file_put_contents(public_path('test_output.txt'), $output);
echo "Written to test_output.txt\n";
