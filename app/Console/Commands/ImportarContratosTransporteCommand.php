<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class ImportarContratosTransporteCommand extends Command
{
    protected $signature = 'quipu:importar-contratos-transporte {--dir= : Directorio con los archivos Excel} {--truncate : Vaciar tabla antes de importar}';
    protected $description = 'Importa masivamente los archivos Excel CTC_GUIAREMISION_SALIDA a la tabla contrato_transporte_carga';

    public function handle()
    {
        $dir = $this->option('dir') ?: 'c:/laragon/www/quipu/archivos_temp/03 CTC-GRR';

        if (!is_dir($dir)) {
            $this->error("El directorio no existe: {$dir}");
            return 1;
        }

        $files = glob(rtrim($dir, '/\\') . '/*.xlsx');

        if (empty($files)) {
            $this->warn("No se encontraron archivos .xlsx en: {$dir}");
            return 0;
        }

        $this->info("Iniciando importación desde: {$dir}");
        $this->info("Archivos encontrados: " . count($files));

        // Vaciar tabla si tiene --truncate o si está vacía
        if ($this->option('truncate') || DB::table('contrato_transporte_carga')->count() === 0) {
            $this->comment("Limpiando tabla contrato_transporte_carga...");
            DB::statement('TRUNCATE TABLE contrato_transporte_carga RESTART IDENTITY');
        }

        $totalInsertados = 0;
        $chunkSize = 1000;
        $batch = [];

        foreach ($files as $file) {
            $filename = basename($file);
            $this->line("Procesando: <info>{$filename}</info>...");

            $zip = new ZipArchive();
            if ($zip->open($file) !== true) {
                $this->error("No se pudo abrir el archivo ZIP/XLSX: {$filename}");
                continue;
            }

            // 1. Cargar Shared Strings
            $sharedStrings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
                $xmlSS = simplexml_load_string($xmlStr);
                foreach ($xmlSS->si as $si) {
                    $text = isset($si->t) ? (string)$si->t : '';
                    if (isset($si->r)) {
                        foreach ($si->r as $r) {
                            $text .= (string)$r->t;
                        }
                    }
                    $sharedStrings[] = $text;
                }
                unset($xmlStr, $xmlSS);
            }

            // 2. Cargar Worksheet
            if ($zip->locateName('xl/worksheets/sheet1.xml') === false) {
                $this->warn("Hoja sheet1.xml no encontrada en: {$filename}");
                $zip->close();
                continue;
            }

            $xmlSheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));

            $currentCtc = [
                'id_ctc' => null,
                'empresa' => null,
                'centro' => null,
                'fecha' => null,
                'nro_ctc' => null,
                'estado' => null,
                'transportista' => null,
                'vehiculo' => null,
                'carreta' => null,
                'departamento_origen' => null,
                'departamento_destino' => null,
                'nombre_servicio' => null,
                'importe' => null,
                'saldo' => null
            ];

            $rowCount = 0;
            $fileValidCount = 0;

            foreach ($xmlSheet->sheetData->row as $r) {
                $rowCount++;
                if ($rowCount === 1) {
                    continue; // Saltar cabecera
                }

                $rowCells = [];
                foreach ($r->c as $c) {
                    $colLetter = preg_replace('/[0-9]/', '', (string)$c['r']);
                    $val = (string)$c->v;
                    if ((string)$c['t'] === 's') {
                        $val = $sharedStrings[intval($val)] ?? $val;
                    }
                    $rowCells[$colLetter] = trim($val);
                }

                $id = $rowCells['A'] ?? '';
                $grr = $rowCells['AA'] ?? '';
                $os = $rowCells['AB'] ?? '';
                $estadoOs = $rowCells['AC'] ?? '';

                // Si viene un ID nuevo, actualizamos el bloque CTC
                if (!empty($id)) {
                    $currentCtc['id_ctc'] = $this->truncate($id, 30);
                    $currentCtc['empresa'] = $this->truncate($rowCells['C'] ?? null, 150);
                    $currentCtc['centro'] = $this->truncate($rowCells['F'] ?? null, 100);
                    $currentCtc['fecha'] = $this->parseExcelDate($rowCells['G'] ?? null);
                    $currentCtc['nro_ctc'] = $this->truncate($rowCells['H'] ?? null, 30);
                    $currentCtc['estado'] = $this->truncate($rowCells['I'] ?? null, 50);
                    $currentCtc['transportista'] = $this->truncate($rowCells['J'] ?? null, 250);
                    $currentCtc['vehiculo'] = $this->truncate($rowCells['Q'] ?? null, 20);
                    $currentCtc['carreta'] = $this->truncate($rowCells['U'] ?? null, 20);
                    $currentCtc['departamento_origen'] = $this->truncate($rowCells['V'] ?? null, 100);
                    $currentCtc['departamento_destino'] = $this->truncate($rowCells['W'] ?? null, 100);
                    $currentCtc['nombre_servicio'] = $this->truncate($rowCells['X'] ?? null, 200);
                    $currentCtc['importe'] = $this->parseNumber($rowCells['Y'] ?? null);
                    $currentCtc['saldo'] = $this->parseNumber($rowCells['Z'] ?? null);
                }

                // Si no hay id_ctc actual, descartar fila
                if (empty($currentCtc['id_ctc'])) {
                    continue;
                }

                // Si la fila no tiene ID, ni GRR, ni OS, es una línea vacía/resumen
                if (empty($id) && empty($grr) && empty($os)) {
                    continue;
                }

                $batch[] = [
                    'id_ctc' => $currentCtc['id_ctc'],
                    'empresa' => $currentCtc['empresa'],
                    'centro' => $currentCtc['centro'],
                    'fecha' => $currentCtc['fecha'],
                    'nro_ctc' => $currentCtc['nro_ctc'],
                    'estado' => $currentCtc['estado'],
                    'transportista' => $currentCtc['transportista'],
                    'vehiculo' => $currentCtc['vehiculo'],
                    'carreta' => $currentCtc['carreta'],
                    'departamento_origen' => $currentCtc['departamento_origen'],
                    'departamento_destino' => $currentCtc['departamento_destino'],
                    'nombre_servicio' => $currentCtc['nombre_servicio'],
                    'importe' => $currentCtc['importe'],
                    'saldo' => $currentCtc['saldo'],
                    'grr' => $this->truncate($grr, 30),
                    'os' => $this->truncate($os, 30),
                    'estado_os' => $this->truncate($estadoOs, 50),
                ];

                $fileValidCount++;

                if (count($batch) >= $chunkSize) {
                    DB::table('contrato_transporte_carga')->insert($batch);
                    $totalInsertados += count($batch);
                    $batch = [];
                }
            }

            $zip->close();
            unset($xmlSheet, $sharedStrings);

            $this->line("  -> Registros procesados de {$filename}: {$fileValidCount}");
        }

        // Insertar remanente
        if (!empty($batch)) {
            DB::table('contrato_transporte_carga')->insert($batch);
            $totalInsertados += count($batch);
            $batch = [];
        }

        // Crear índices si no existen para máxima velocidad de consulta
        DB::statement('CREATE INDEX IF NOT EXISTS idx_ctc_os ON contrato_transporte_carga(os)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_ctc_nro ON contrato_transporte_carga(nro_ctc)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_ctc_id_ctc ON contrato_transporte_carga(id_ctc)');

        // Sincronizar OS vacías desde guia_remision_salida si la tabla existe
        $tableExists = DB::select("SELECT 1 FROM information_schema.tables WHERE table_schema='public' AND table_name='guia_remision_salida'");
        if (!empty($tableExists)) {
            $this->comment("Sincronizando contratos de transporte con guías de remisión...");
            $resueltosCtc = DB::update("
                WITH gr_distinct AS (
                    SELECT DISTINCT ON (guia_remision, CASE WHEN empresa LIKE '%INTERNACIONAL%' THEN 'II' ELSE 'IS' END)
                        guia_remision, 
                        CASE WHEN empresa LIKE '%INTERNACIONAL%' THEN 'II' ELSE 'IS' END as emp_tipo,
                        salida
                    FROM guia_remision_salida
                    WHERE salida IS NOT NULL AND TRIM(salida) <> ''
                    ORDER BY guia_remision, CASE WHEN empresa LIKE '%INTERNACIONAL%' THEN 'II' ELSE 'IS' END, id_guia DESC
                )
                UPDATE contrato_transporte_carga c
                SET os = g.salida
                FROM gr_distinct g
                WHERE c.grr = g.guia_remision
                  AND (
                      (c.empresa LIKE '%INTERNACIONAL%' AND g.emp_tipo = 'II') OR
                      (c.empresa LIKE '%COMERCIAL%' AND g.emp_tipo = 'IS')
                  )
                  AND (c.os IS NULL OR TRIM(c.os) = '')
            ");
            $this->line("  -> Órdenes de salida asignadas a contratos de transporte: {$resueltosCtc}");
        }

        $this->info("=================================================");
        $this->info("Importación finalizada con éxito.");
        $this->info("Total de registros insertados: {$totalInsertados}");
        $this->info("=================================================");

        return 0;
    }

    private function parseExcelDate($val): ?string
    {
        if (empty($val)) {
            return null;
        }
        $val = trim($val);
        if (is_numeric($val) && intval($val) > 20000 && intval($val) < 60000) {
            return gmdate('Y-m-d', (intval($val) - 25569) * 86400);
        }
        $ts = strtotime($val);
        if ($ts !== false && $ts > 0) {
            return date('Y-m-d', $ts);
        }
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        return null;
    }

    private function parseNumber($val): ?float
    {
        if ($val === null || $val === '') {
            return null;
        }
        $cleaned = str_replace([',', ' '], ['', ''], trim($val));
        return is_numeric($cleaned) ? round(floatval($cleaned), 2) : 0.0;
    }

    private function truncate(?string $str, int $length): ?string
    {
        if ($str === null || $str === '') {
            return null;
        }
        $t = trim($str);
        return mb_substr($t, 0, $length);
    }
}
