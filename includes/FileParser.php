<?php
/**
 * FileParser — Lee archivos de programación de cargas (.XLS, .XLSX, .CSV, .TXT)
 *
 * Formato esperado del archivo Agrosuper:
 * Columnas: Nº de transporte | Cliente | Descp. Centro | FH Citación | Tipo |
 *           Pallet Cg | Pallet Fr | Observaciones | Fec.Prog.
 *
 * Lógica de agrupación:
 *   - Filas agrupadas por "Nº de transporte" (campo clave, puede estar vacío en filas 2+)
 *   - Dentro de cada grupo: filas 1..N-1 = paradas de carga, fila N = destino
 *   - fh_real = fh_citacion - 1 hora (configurable vía $horasResta)
 */

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

class FileParser
{
    /** Horas a restar de FH Citación para obtener hora real */
    private int $horasResta;

    /** Índices de columna (0-based) — ajustable si el cliente cambia el orden */
    private array $colMap = [
        'nro_transporte' => 0,  // A: Nº de transporte
        'cliente'        => 1,  // B: Cliente
        'descp_centro'   => 2,  // C: Descp. Centro
        'fh_citacion'    => 3,  // D: FH Citación
        'tipo'           => 4,  // E: Tipo
        'pallet_cg'      => 5,  // F: Pallet Cg
        'pallet_fr'      => 6,  // G: Pallet Fr
        'observaciones'  => 7,  // H: Observaciones
        'fec_prog'       => 8,  // I: Fec.Prog.
    ];

    public array $errors   = [];
    public array $warnings = [];

    public function __construct(int $horasResta = 1)
    {
        $this->horasResta = $horasResta;
    }

    /**
     * Parsear archivo y retornar array de viajes estructurados.
     *
     * @param  string $filePath  Ruta absoluta del archivo
     * @return array[]           Array de viajes, cada uno con 'paradas' anidadas
     */
    public function parse(string $filePath): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        $rawRows = match(true) {
            in_array($ext, ['xls','xlsx']) => $this->readSpreadsheet($filePath),
            in_array($ext, ['csv','txt'])  => $this->readCsv($filePath),
            default => throw new RuntimeException("Extensión no soportada: $ext")
        };

        return $this->buildViajes($rawRows);
    }

    // ─── Lectores ─────────────────────────────────────────────────────────────

    private function readSpreadsheet(string $path): array
    {
        $spreadsheet = IOFactory::load($path);
        $sheet       = $spreadsheet->getActiveSheet();
        $rows        = [];

        foreach ($sheet->getRowIterator() as $rowIdx => $row) {
            $cells = [];
            foreach ($row->getCellIterator() as $cell) {
                $val = $cell->getValue();

                // Convertir fechas serializadas de Excel
                if ($cell->getDataType() === 'n' && SpreadsheetDate::isDateTime($cell)) {
                    $ts  = SpreadsheetDate::excelToTimestamp($val);
                    $val = date('d-m-Y H:i', $ts);
                }
                $cells[] = $val !== null ? trim((string)$val) : '';
            }

            // Saltar fila de encabezados (primera fila no vacía)
            if ($rowIdx === 1) {
                if ($this->isHeaderRow($cells)) continue;
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    private function readCsv(string $path): array
    {
        $delimiter = $this->detectDelimiter($path);
        $rows      = [];
        $handle    = fopen($path, 'r');
        if (!$handle) throw new RuntimeException("No se pudo abrir el archivo: $path");

        $firstRow = true;
        while (($line = fgetcsv($handle, 0, $delimiter)) !== false) {
            if ($firstRow) {
                $firstRow = false;
                if ($this->isHeaderRow(array_map('strval', $line))) continue;
            }
            $rows[] = array_map('trim', array_map('strval', $line));
        }
        fclose($handle);
        return $rows;
    }

    private function detectDelimiter(string $path): string
    {
        $line = fgets(fopen($path, 'r'));
        foreach ([';', ',', "\t", '|'] as $d) {
            if (substr_count($line, $d) > 1) return $d;
        }
        return ';';
    }

    private function isHeaderRow(array $cells): bool
    {
        $first = strtolower(trim($cells[0] ?? ''));
        return str_contains($first, 'nro') || str_contains($first, 'transporte') || str_contains($first, 'n°');
    }

    // ─── Constructor de viajes ────────────────────────────────────────────────

    /**
     * Agrupa filas por Nº transporte y construye la estructura de viajes+paradas.
     */
    private function buildViajes(array $rawRows): array
    {
        // 1. Agrupar filas por nro_transporte (el campo sólo aparece en la 1ª fila del grupo)
        $groups     = [];
        $currentNro = null;

        foreach ($rawRows as $row) {
            $nro = $this->cell($row, 'nro_transporte');
            if ($nro !== '') {
                $currentNro = $nro;
            }
            if ($currentNro === null) continue; // filas antes del primer viaje

            $groups[$currentNro][] = $row;
        }

        // 2. Construir cada viaje
        $viajes = [];
        foreach ($groups as $nro => $rows) {
            if (count($rows) < 1) continue;

            $firstRow = $rows[0];
            $lastRow  = $rows[count($rows) - 1];

            $viaje = [
                'nro_transporte'  => $nro,
                'cliente_nombre'  => $this->cell($firstRow, 'cliente'),
                'tipo_carga'      => $this->cell($firstRow, 'tipo'),
                'fecha_programada'=> $this->parseDate($this->cell($firstRow, 'fec_prog')),
                'paradas'         => [],
            ];

            // Paradas de carga: todas las filas excepto la última
            $cargas = count($rows) > 1 ? array_slice($rows, 0, -1) : [];
            foreach ($cargas as $idx => $row) {
                $fhCit = $this->parseDateTime($this->cell($row, 'fh_citacion'));
                $viaje['paradas'][] = [
                    'orden'        => $idx + 1,
                    'planta_nombre'=> $this->cell($row, 'descp_centro'),
                    'tipo'         => 'carga',
                    'fh_citacion'  => $fhCit,
                    'fh_real'      => $this->restaHoras($fhCit),
                    'pallet_cg'    => $this->parseFloat($this->cell($row, 'pallet_cg')),
                    'pallet_fr'    => $this->parseFloat($this->cell($row, 'pallet_fr')),
                    'observaciones'=> $this->cell($row, 'observaciones'),
                ];
            }

            // Última fila = destino
            $fhDest = $this->parseDateTime($this->cell($lastRow, 'fh_citacion'));
            $viaje['paradas'][] = [
                'orden'        => count($cargas) + 1,
                'planta_nombre'=> $this->cell($lastRow, 'descp_centro'),
                'tipo'         => 'destino',
                'fh_citacion'  => $fhDest,
                'fh_real'      => $this->restaHoras($fhDest),
                'pallet_cg'    => $this->parseFloat($this->cell($lastRow, 'pallet_cg')),
                'pallet_fr'    => $this->parseFloat($this->cell($lastRow, 'pallet_fr')),
                'observaciones'=> $this->cell($lastRow, 'observaciones'),
            ];

            $viajes[] = $viaje;
        }

        return $viajes;
    }

    // ─── Importar viajes a BD ─────────────────────────────────────────────────

    /**
     * Importar viajes parseados a la base de datos.
     * Retorna ['insertados'=>n, 'actualizados'=>n, 'errores'=>[]]
     */
    public function importar(array $viajes, PDO $pdo, int $archivoId, int $userId): array
    {
        $ins = 0; $upd = 0; $errs = [];

        foreach ($viajes as $v) {
            try {
                // Resolver cliente_id por nombre
                $clienteId = $this->getOrCreateCliente($pdo, $v['cliente_nombre']);

                // ¿Existe ya este nro_transporte?
                $stmt = $pdo->prepare("SELECT id FROM viajes WHERE nro_transporte = ?");
                $stmt->execute([$v['nro_transporte']]);
                $existing = $stmt->fetchColumn();

                if ($existing) {
                    // Actualizar datos base (no sobreescribir recursos ya asignados)
                    $pdo->prepare("UPDATE viajes SET cliente_id=?,tipo_carga=?,fecha_programada=?,archivo_id=?,updated_at=NOW()
                                   WHERE id=?")
                        ->execute([$clienteId, $v['tipo_carga'], $v['fecha_programada'], $archivoId, $existing]);
                    $viajeId = $existing;
                    // Reemplazar paradas
                    $pdo->prepare("DELETE FROM viaje_paradas WHERE viaje_id=?")->execute([$viajeId]);
                    $upd++;
                } else {
                    $pdo->prepare("INSERT INTO viajes (nro_transporte,cliente_id,tipo_carga,fecha_programada,archivo_id,created_by)
                                   VALUES (?,?,?,?,?,?)")
                        ->execute([$v['nro_transporte'],$clienteId,$v['tipo_carga'],$v['fecha_programada'],$archivoId,$userId]);
                    $viajeId = (int)$pdo->lastInsertId();
                    $ins++;
                }

                // Insertar paradas
                $stmtP = $pdo->prepare(
                    "INSERT INTO viaje_paradas (viaje_id,orden,planta_id,planta_nombre,tipo,fh_citacion,fh_real,pallet_cg,pallet_fr,observaciones)
                     VALUES (?,?,?,?,?,?,?,?,?,?)"
                );
                foreach ($v['paradas'] as $p) {
                    $plantaId = $p['planta_nombre'] ? $this->getOrCreatePlanta($pdo, $p['planta_nombre']) : null;
                    $stmtP->execute([
                        $viajeId,
                        $p['orden'],
                        $plantaId,
                        $p['planta_nombre'],
                        $p['tipo'],
                        $p['fh_citacion'],
                        $p['fh_real'],
                        $p['pallet_cg'],
                        $p['pallet_fr'],
                        $p['observaciones'],
                    ]);
                }
            } catch (Throwable $e) {
                $errs[] = "Nro {$v['nro_transporte']}: " . $e->getMessage();
            }
        }

        return ['insertados' => $ins, 'actualizados' => $upd, 'errores' => $errs];
    }

    // ─── Helpers BD ──────────────────────────────────────────────────────────

    private function getOrCreateCliente(PDO $pdo, string $nombre): ?int
    {
        if (!$nombre) return null;
        $stmt = $pdo->prepare("SELECT id FROM clientes WHERE LOWER(nombre)=LOWER(?) LIMIT 1");
        $stmt->execute([trim($nombre)]);
        $id = $stmt->fetchColumn();
        if ($id) return (int)$id;
        $pdo->prepare("INSERT INTO clientes (nombre) VALUES (?)")->execute([trim($nombre)]);
        return (int)$pdo->lastInsertId();
    }

    private function getOrCreatePlanta(PDO $pdo, string $nombre): int
    {
        $stmt = $pdo->prepare("SELECT id FROM plantas WHERE LOWER(nombre)=LOWER(?) LIMIT 1");
        $stmt->execute([trim($nombre)]);
        $id = $stmt->fetchColumn();
        if ($id) return (int)$id;
        $pdo->prepare("INSERT INTO plantas (nombre, tipo) VALUES (?, 'ambos')")->execute([trim($nombre)]);
        return (int)$pdo->lastInsertId();
    }

    // ─── Helpers de parsing ───────────────────────────────────────────────────

    private function cell(array $row, string $col): string
    {
        $idx = $this->colMap[$col] ?? 0;
        return trim($row[$idx] ?? '');
    }

    private function parseDateTime(string $val): ?string
    {
        if (!$val) return null;
        // Soportar formatos: "16-03-2026 05:00", "16/03/2026 5:00", "2026-03-16 05:00"
        $formats = ['d-m-Y H:i','d/m/Y H:i','Y-m-d H:i','d-m-Y H:i:s','d/m/Y H:i:s'];
        foreach ($formats as $fmt) {
            $dt = DateTime::createFromFormat($fmt, $val);
            if ($dt) return $dt->format('Y-m-d H:i:s');
        }
        // Fallback strtotime
        $ts = strtotime($val);
        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    private function parseDate(string $val): ?string
    {
        if (!$val) return null;
        $formats = ['d-m-Y','d/m/Y','Y-m-d'];
        foreach ($formats as $fmt) {
            $dt = DateTime::createFromFormat($fmt, $val);
            if ($dt) return $dt->format('Y-m-d');
        }
        $ts = strtotime($val);
        return $ts ? date('Y-m-d', $ts) : null;
    }

    private function restaHoras(?string $dt): ?string
    {
        if (!$dt) return null;
        $ts = strtotime($dt);
        return $ts ? date('Y-m-d H:i:s', $ts - ($this->horasResta * 3600)) : null;
    }

    private function parseFloat(string $val): float
    {
        $val = str_replace([',', ' '], ['.', ''], $val);
        return is_numeric($val) ? (float)$val : 0.0;
    }
}
