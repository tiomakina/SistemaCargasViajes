<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin']);

$msg = $msgType = '';
$dumpsDir = BACKUP_PATH;
if (!is_dir($dumpsDir)) mkdir($dumpsDir, 0755, true);

// ── Generar nuevo backup ──────────────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'backup') {
    $filename = DB_NAME . '_' . date('Ymd_His') . '.sql';
    $filepath = $dumpsDir . '/' . $filename;

    // Intentar mysqldump
    $cmd = sprintf(
        'mysqldump --host=%s --port=%s --user=%s --password=%s %s > %s 2>&1',
        escapeshellarg(DB_HOST),
        escapeshellarg(DB_PORT),
        escapeshellarg(DB_USER),
        escapeshellarg(DB_PASS),
        escapeshellarg(DB_NAME),
        escapeshellarg($filepath)
    );

    exec($cmd, $output, $code);

    if ($code === 0 && file_exists($filepath) && filesize($filepath) > 100) {
        $msg = "Backup creado: <strong>$filename</strong> (" . number_format(filesize($filepath)/1024, 1) . " KB)";
        $msgType = 'success';
        registrarLog('backup','crear_backup',$filename);
    } else {
        // Fallback: exportar con PDO si mysqldump no está disponible
        try {
            $sql = "-- LASAMA Cargas Backup\n-- Fecha: " . date('Y-m-d H:i:s') . "\n-- BD: " . DB_NAME . "\n\n";
            $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($tables as $table) {
                $sql .= "-- Tabla: $table\n";
                $sql .= $pdo->query("SHOW CREATE TABLE `$table`")->fetchColumn(1) . ";\n\n";
                $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
                if ($rows) {
                    $cols = '`' . implode('`,`', array_keys($rows[0])) . '`';
                    foreach ($rows as $row) {
                        $vals = array_map(function($v) use ($pdo) {
                            return $v === null ? 'NULL' : $pdo->quote($v);
                        }, $row);
                        $sql .= "INSERT INTO `$table` ($cols) VALUES (" . implode(',', $vals) . ");\n";
                    }
                    $sql .= "\n";
                }
            }
            file_put_contents($filepath, $sql);
            $msg = "Backup creado (PHP): <strong>$filename</strong> (" . number_format(filesize($filepath)/1024, 1) . " KB)";
            $msgType = 'success';
        } catch (Throwable $e) {
            $msg = 'Error al crear backup: ' . e($e->getMessage()); $msgType = 'danger';
        }
    }
}

// ── Descargar backup ──────────────────────────────────────────────────────────
if (isset($_GET['dl'])) {
    $file = basename($_GET['dl']);
    $path = $dumpsDir . '/' . $file;
    if (file_exists($path) && pathinfo($path, PATHINFO_EXTENSION) === 'sql') {
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $file . '"');
        header('Content-Length: ' . filesize($path));
        readfile($path);
        exit();
    }
}

// ── Eliminar backup ───────────────────────────────────────────────────────────
if (isset($_POST['action']) && $_POST['action'] === 'delete') {
    $file = basename($_POST['file'] ?? '');
    $path = $dumpsDir . '/' . $file;
    if ($file && file_exists($path) && pathinfo($path, PATHINFO_EXTENSION) === 'sql') {
        unlink($path);
        $msg = "Archivo eliminado: $file"; $msgType = 'success';
    }
}

// Listar archivos
$archivos = glob($dumpsDir . '/*.sql') ?: [];
usort($archivos, fn($a,$b) => filemtime($b) - filemtime($a));

pageHead('Respaldo Base de Datos'); mostrarMenu();
?>
<div class="content-wrapper container-fluid" style="max-width:900px">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-database-down text-primary"></i> Respaldo de Base de Datos</h4>
    <form method="post">
        <input type="hidden" name="action" value="backup">
        <button class="btn btn-success"><i class="bi bi-download"></i> Generar Backup Ahora</button>
    </form>
</div>

<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=$msg?></div><?php endif; ?>

<div class="alert alert-info small">
    <i class="bi bi-info-circle"></i>
    Los backups se guardan en <code><?=e($dumpsDir)?></code>.
    Se recomienda programar respaldos automáticos con Tarea Programada (Windows) o cron (Linux).
</div>

<div class="card"><div class="table-responsive">
<table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr><th>Archivo</th><th>Tamaño</th><th>Fecha</th><th></th></tr></thead>
<tbody>
<?php foreach($archivos as $f):
    $name = basename($f);
    $size = filesize($f);
    $date = filemtime($f);
?>
<tr>
    <td><i class="bi bi-file-earmark-code text-success"></i> <?=e($name)?></td>
    <td><?=number_format($size/1024, 1)?> KB</td>
    <td><?=date('d-m-Y H:i', $date)?></td>
    <td>
        <a href="?dl=<?=urlencode($name)?>" class="btn btn-sm btn-outline-success py-0 px-1">
            <i class="bi bi-cloud-download"></i> Descargar
        </a>
        <form method="post" class="d-inline" onsubmit="return confirm('¿Eliminar este backup?')">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="file" value="<?=e($name)?>">
            <button class="btn btn-sm btn-outline-danger py-0 px-1">
                <i class="bi bi-trash"></i>
            </button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
<?php if(!$archivos): ?><tr><td colspan="4" class="text-center text-muted py-3">Sin backups aún. Genere el primero.</td></tr><?php endif; ?>
</tbody>
</table>
</div></div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
