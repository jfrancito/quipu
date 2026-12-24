<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class ImportarGuiasRemisionCommand extends Command
{
    protected $signature = 'quipu:importar-guias-remision {--dir= : Directorio base con las carpetas de años} {--truncate : Vaciar tabla antes de importar}';
    protected $description = 'Importa masivamente los archivos Excel 04 GGR-OS a la tabla guia_remision_salida';

    public function handle()
    {
        $baseDir = $this->option('dir') ?: 'c:/laragon/www/quipu/archivos_temp/04 GGR-OS';

        if (!is_dir($baseDir)) {
            $this->error("El directorio no existe: {$baseDir}");
            return 1;
        }

        // Buscar archivos .xlsx recursivamente en carpetas de años
        $files = glob(rtrim($baseDir, '/\\') . '/*/*.xlsx');
        if (empty($files)) {
            $files = glob(rtrim($baseDir, '/\\') . '/*.xlsx');
        }

        if (empty($files)) {
            $this->warn("No se encontraron archivos .xlsx en: {$baseDir}");
            return 0;
        }

        // Ordenar archivos cronológicamente
        sort($files);

        $this->info("Iniciando importación desde: {$baseDir}");
        $this->info("Archivos encontrados: " . count($files));

        // Vaciar tabla si tiene --truncate o si está vacía
        if ($this->option('truncate') || DB::table('guia_remision_salida')->count() === 0) {
            $this->comment("Limpiando tabla guia_remision_salida...");
            DB::statement('TRUNCATE TABLE guia_remision_salida RESTART IDENTITY');
        }

        $totalInsertados = 0;
        $chunkSize = 1000;
        $batch = [];
        $now = date('Y-m-d H:i:s');

        foreach ($files as $file) {
            $filename = basename($file);
            $this->line("Procesando: <info>{$filename}</info>...");

            // Determinar prefijo y empresa
            preg_match('/(II|IS)/i', $filename, $m);
            $prefijo = strtoupper($m[1] ?? 'II');
            $empresa = ($prefijo === 'IS') ? 'INDUAMERICA COMERCIAL SAC' : 'INDUAMERICA INTERNACIONAL S.A.C.';

            $zip = new ZipArchive();
            if ($zip->open($file) !== true) {
                $this->error("No se pudo abrir el archivo ZIP/XLSX: {$filename}");
                continue;
            }

            // Cargar Shared Strings si existen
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

            // Cargar Hoja 1
            if ($zip->locateName('xl/worksheets/sheet1.xml') === false) {
                $this->warn("Hoja sheet1.xml no encontrada en: {$filename}");
                $zip->close();
                continue;
            }

            $xmlSheet = simplexml_load_string($zip->getFromName('xl/worksheets/sheet1.xml'));

            // Mapeo dinámico de cabeceras en fila 15
            $colMap = [];
            $headerRowFound = false;

            // Datos de la guía actual para FillDown
            $currentGuia = [
                'centro' => null,
                'codigo' => null,
                'fecha' => null,
                'modulo' => null,
                'guia_remision' => null,
                'estado' => null,
                'cliente' => null,
                'motivo' => null,
                'empresa_transporte' => null,
                'placa' => null,
                'departamento_origen' => null,
                'departamento_destino' => null,
                'tipo' => null,
                'nro_recibo' => null,
                'monto' => null,
                'fecha_detraccion' => null,
            ];

            $fileValidCount = 0;

            foreach ($xmlSheet->sheetData->row as $r) {
                $rowNum = (int)$r['r'];

                // Fila 15 contiene las cabeceras
                if ($rowNum === 15) {
                    foreach ($r->c as $c) {
                        $colLetter = preg_replace('/[0-9]/', '', (string)$c['r']);
                        $val = (string)$c->v;
                        if ((string)$c['t'] === 's') {
                            $val = $sharedStrings[intval($val)] ?? $val;
                        }
                        if (isset($c->is->t)) {
                            $val = (string)$c->is->t;
                        }
                        $norm = mb_strtoupper(trim($val), 'UTF-8');
                        // Normalizar acentos
                        $norm = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú'], ['A', 'E', 'I', 'O', 'U'], $norm);

                        if ($norm === 'CENTRO') $colMap['centro'] = $colLetter;
                        elseif ($norm === 'CODIGO') $colMap['codigo'] = $colLetter;
                        elseif ($norm === 'FECHA') $colMap['fecha'] = $colLetter;
                        elseif ($norm === 'MODULO') $colMap['modulo'] = $colLetter;
                        elseif (str_contains($norm, 'GUIA REMISION')) $colMap['guia_remision'] = $colLetter;
                        elseif ($norm === 'ESTADO') $colMap['estado'] = $colLetter;
                        elseif ($norm === 'CLIENTE') $colMap['cliente'] = $colLetter;
                        elseif ($norm === 'MOTIVO') $colMap['motivo'] = $colLetter;
                        elseif (str_contains($norm, 'EMPRESA TRANSPORTE')) $colMap['empresa_transporte'] = $colLetter;
                        elseif ($norm === 'PLACA') $colMap['placa'] = $colLetter;
                        elseif (str_contains($norm, 'DEPARTAMENTO ORIGEN')) $colMap['departamento_origen'] = $colLetter;
                        elseif (str_contains($norm, 'DEPARTAMENTO DESTINO')) $colMap['departamento_destino'] = $colLetter;
                        elseif ($norm === 'TIPO') $colMap['tipo'] = $colLetter;
                        elseif (str_contains($norm, 'RECIBO')) $colMap['nro_recibo'] = $colLetter;
                        elseif ($norm === 'MONTO') $colMap['monto'] = $colLetter;
                        elseif (str_contains($norm, 'DETRACCION')) $colMap['fecha_detraccion'] = $colLetter;
                        elseif ($norm === 'PRODUCTO') $colMap['producto'] = $colLetter;
                        elseif (str_contains($norm, 'CANTIDAD')) $colMap['cantidad_grr'] = $colLetter;
                        elseif ($norm === 'SALIDA') $colMap['salida'] = $colLetter;
                        elseif (str_contains($norm, 'ORDEN VENTA')) $colMap['orden_venta'] = $colLetter;
                    }
                    $headerRowFound = true;
                    continue;
                }

                if ($rowNum < 16 || !$headerRowFound) {
                    continue; // Saltar filas anteriores a la 16
                }

                // Extraer valores de celdas
                $rowCells = [];
                foreach ($r->c as $c) {
                    $colLetter = preg_replace('/[0-9]/', '', (string)$c['r']);
                    $val = (string)$c->v;
                    if ((string)$c['t'] === 's') {
                        $val = $sharedStrings[intval($val)] ?? $val;
                    }
                    if (isset($c->is->t)) {
                        $val = (string)$c->is->t;
                    }
                    $rowCells[$colLetter] = trim($val);
                }

                $codigoCell = isset($colMap['codigo']) ? ($rowCells[$colMap['codigo']] ?? '') : '';
                $guiaCell = isset($colMap['guia_remision']) ? ($rowCells[$colMap['guia_remision']] ?? '') : '';

                // Si viene un código o guía nuevo, actualizamos el bloque guía para FillDown
                if (!empty($codigoCell) || !empty($guiaCell)) {
                    $currentGuia['centro'] = $this->truncate($this->getVal($rowCells, $colMap, 'centro'), 100);
                    $currentGuia['codigo'] = $this->truncate($codigoCell, 50);
                    $currentGuia['fecha'] = $this->parseExcelDate($this->getVal($rowCells, $colMap, 'fecha'));
                    $currentGuia['modulo'] = $this->truncate($this->getVal($rowCells, $colMap, 'modulo'), 50);
                    
                    // Limpiar guía de remisión: quitar espacios entre letras y números (ej: 'T005 - 00000197' -> 'T005-00000197')
                    $rawGuia = $this->getVal($rowCells, $colMap, 'guia_remision');
                    $cleanGuia = str_replace(' ', '', $rawGuia);
                    $currentGuia['guia_remision'] = $this->truncate($cleanGuia, 50);

                    $currentGuia['estado'] = $this->truncate($this->getVal($rowCells, $colMap, 'estado'), 50);
                    $currentGuia['cliente'] = $this->truncate($this->getVal($rowCells, $colMap, 'cliente'), 250);
                    $currentGuia['motivo'] = $this->truncate($this->getVal($rowCells, $colMap, 'motivo'), 150);
                    $currentGuia['empresa_transporte'] = $this->truncate($this->getVal($rowCells, $colMap, 'empresa_transporte'), 250);
                    $currentGuia['placa'] = $this->truncate($this->getVal($rowCells, $colMap, 'placa'), 50);
                    $currentGuia['departamento_origen'] = $this->truncate($this->getVal($rowCells, $colMap, 'departamento_origen'), 100);
                    $currentGuia['departamento_destino'] = $this->truncate($this->getVal($rowCells, $colMap, 'departamento_destino'), 100);
                    $currentGuia['tipo'] = $this->truncate($this->getVal($rowCells, $colMap, 'tipo'), 50);
                    $currentGuia['nro_recibo'] = $this->truncate($this->getVal($rowCells, $colMap, 'nro_recibo'), 50);
                    $currentGuia['monto'] = $this->parseNumber($this->getVal($rowCells, $colMap, 'monto'));
                    $currentGuia['fecha_detraccion'] = $this->parseExcelDate($this->getVal($rowCells, $colMap, 'fecha_detraccion'));
                }

                // Si no hay guía remisión activa en FillDown, saltar fila
                if (empty($currentGuia['guia_remision'])) {
                    continue;
                }

                $producto = $this->truncate($this->getVal($rowCells, $colMap, 'producto'), 250);
                $salida = $this->truncate($this->getVal($rowCells, $colMap, 'salida'), 50);
                $cantidad = $this->parseNumber($this->getVal($rowCells, $colMap, 'cantidad_grr'));
                $ordenVenta = $this->truncate($this->getVal($rowCells, $colMap, 'orden_venta'), 50);

                // Si la fila no tiene producto ni salida ni cantidad y no es un nuevo encabezado, ignorar
                if (empty($producto) && empty($salida) && empty($cantidad) && empty($codigoCell)) {
                    continue;
                }

                $batch[] = [
                    'prefijo' => $prefijo,
                    'empresa' => $empresa,
                    'centro' => $currentGuia['centro'],
                    'codigo' => $currentGuia['codigo'],
                    'fecha' => $currentGuia['fecha'],
                    'modulo' => $currentGuia['modulo'],
                    'guia_remision' => $currentGuia['guia_remision'],
                    'estado' => $currentGuia['estado'],
                    'cliente' => $currentGuia['cliente'],
                    'motivo' => $currentGuia['motivo'],
                    'empresa_transporte' => $currentGuia['empresa_transporte'],
                    'placa' => $currentGuia['placa'],
                    'departamento_origen' => $currentGuia['departamento_origen'],
                    'departamento_destino' => $currentGuia['departamento_destino'],
                    'tipo' => $currentGuia['tipo'],
                    'nro_recibo' => $currentGuia['nro_recibo'],
                    'monto' => $currentGuia['monto'],
                    'fecha_detraccion' => $currentGuia['fecha_detraccion'],
                    'producto' => $producto,
                    'cantidad_grr' => $cantidad,
                    'salida' => $salida,
                    'orden_venta' => $ordenVenta,
                    'archivo_origen' => $filename,
                    'created_at' => $now,
                ];

                $fileValidCount++;

                if (count($batch) >= $chunkSize) {
                    DB::table('guia_remision_salida')->insert($batch);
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
            DB::table('guia_remision_salida')->insert($batch);
            $totalInsertados += count($batch);
            $batch = [];
        }

        // Crear índices para consultas ultrarrápidas
        $this->comment("Creando índices en guia_remision_salida...");
        DB::statement('CREATE INDEX IF NOT EXISTS idx_grr_guia ON guia_remision_salida(guia_remision)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_grr_salida ON guia_remision_salida(salida)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_grr_empresa ON guia_remision_salida(empresa)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_grr_prefijo ON guia_remision_salida(prefijo)');
        DB::statement('CREATE INDEX IF NOT EXISTS idx_grr_emp_guia ON guia_remision_salida(empresa, guia_remision)');

        // 1. Resolver salidas vacías buscando orden_venta en venta_arroz_costeada
        $this->comment("Resolviendo salidas vacías desde órdenes de venta (venta_arroz_costeada)...");
        $resueltasSalida = DB::update("
            UPDATE guia_remision_salida g
            SET salida = v.orden_salida
            FROM (
                SELECT DISTINCT orden, orden_salida
                FROM venta_arroz_costeada
                WHERE orden IS NOT NULL AND orden != ''
                  AND orden_salida IS NOT NULL AND orden_salida != ''
            ) v
            WHERE g.orden_venta = v.orden
              AND (g.salida IS NULL OR TRIM(g.salida) = '')
        ");
        $this->line("  -> Salidas resueltas en guías: {$resueltasSalida}");

        // 2. Sincronizar órdenes de salida (OS) vacías en contrato_transporte_carga
        $this->comment("Sincronizando contratos de transporte (contrato_transporte_carga) con guías...");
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

        $this->info("=================================================");
        $this->info("Importación de Guías de Remisión finalizada con éxito.");
        $this->info("Total de registros insertados: {$totalInsertados}");
        $this->info("=================================================");

        return 0;
    }

    private function getVal(array $rowCells, array $colMap, string $key): ?string
    {
        if (!isset($colMap[$key])) {
            return null;
        }
        return $rowCells[$colMap[$key]] ?? null;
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
