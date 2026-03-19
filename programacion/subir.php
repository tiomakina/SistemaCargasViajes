<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
require_once __DIR__ . '/../includes/FileParser.php';
checkLogin(); checkRol(['admin','trafico']);

$msg = $msgType = '';
$preview = null;
$archivoId = null;

// ── PASO 1: Subir archivo y generar preview ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['archivo'])) {
    $file    = $_FILES['archivo'];
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['xls','xlsx','csv','txt'];

    if (!in_array($ext, $allowed)) {
        $msg = 'Extensión no permitida. Use: .xls, .xlsx, .csv o .txt'; $msgType = 'danger';
    } elseif ($file['size'] > 10 * 1024 * 1024) {
        $msg = 'El archivo excede 10 MB.'; $msgType = 'danger';
    } else {
        $nombreGuardado = date('Ymd_His') . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
        $destPath = UPLOADS_PATH . '/' . $nombreGuardado;

        if (!is_dir(UPLOADS_PATH)) mkdir(UPLOADS_PATH, 0755, true);
        if (move_uploaded_file($file['tmp_name'], $destPath)) {
            // Registrar en BD como 'pendiente'
            $clienteId = (int)($_POST['cliente_id'] ?? 0) ?: null;
            $pdo->prepare("INSERT INTO archivos_programacion (nombre_original,nombre_guardado,cliente_id,usuario_id,estado) VALUES (?,?,?,?,'pendiente')")
                ->execute([$file['name'], $nombreGuardado, $clienteId, $_SESSION['user_id']]);
            $archivoId = (int)$pdo->lastInsertId();
            $_SESSION['archivo_pending'] = $archivoId;

            // Parsear y mostrar preview
            try {
                $horasResta = (int)getConfig('HORAS_CITACION', '1');
                $parser  = new FileParser($horasResta);
                $viajes  = $parser->parse($destPath);
                $preview = $viajes;
                $pdo->prepare("UPDATE archivos_programacion SET total_viajes=? WHERE id=?")
                    ->execute([count($viajes), $archivoId]);
                registrarLog('programacion','subir_archivo',"Archivo: {$file['name']}, viajes: ".count($viajes));
            } catch (Throwable $e) {
                $msg = 'Error al leer el archivo: ' . e($e->getMessage()); $msgType = 'danger';
                $pdo->prepare("UPDATE archivos_programacion SET estado='error',mensaje_error=? WHERE id=?")
                    ->execute([$e->getMessage(), $archivoId]);
                $archivoId = null;
            }
        } else {
            $msg = 'Error al guardar el archivo en el servidor.'; $msgType = 'danger';
        }
    }
}

$clientes = getClientesActivos($pdo);

pageHead('Subir Programación', false); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<h4 class="mb-3"><i class="bi bi-upload text-primary"></i> Subir Archivo de Programación</h4>

<?php if ($msg): ?>
<div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=$msg?></div>
<?php endif; ?>

<?php if (!$preview): ?>
<!-- Formulario de subida -->
<div class="card" style="max-width:640px">
<div class="card-header bg-primary text-white"><i class="bi bi-file-earmark-arrow-up"></i> Seleccionar Archivo</div>
<div class="card-body">
<form method="post" enctype="multipart/form-data" id="uploadForm">
    <div class="upload-zone mb-3" id="uploadZone" onclick="document.getElementById('archivoInput').click()">
        <div class="upload-icon"><i class="bi bi-cloud-upload"></i></div>
        <div class="fw-semibold mb-1">Arrastra tu archivo aquí o haz clic para seleccionar</div>
        <div class="text-muted small">Formatos aceptados: .xls, .xlsx, .csv, .txt — Máximo 10 MB</div>
        <div id="uploadFileName" class="mt-2 small text-primary fw-semibold" style="display:none"></div>
    </div>
    <input type="file" class="d-none" name="archivo" id="archivoInput" accept=".xls,.xlsx,.csv,.txt" required>
    <div class="mb-3">
        <label class="form-label">Cliente (opcional — se detecta del archivo)</label>
        <select class="form-select" name="cliente_id">
            <option value="">— Detectar del archivo —</option>
            <?php foreach($clientes as $c): ?><option value="<?=$c['id']?>"><?=e($c['nombre'])?></option><?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-eye"></i> Cargar y Vista Previa
    </button>
</form>
</div>
</div>
<script>
// Drag & drop
const zone = document.getElementById('uploadZone');
const input = document.getElementById('archivoInput');
const label = document.getElementById('uploadFileName');
['dragenter','dragover'].forEach(e => zone.addEventListener(e, ev => { ev.preventDefault(); zone.classList.add('border-primary'); }));
['dragleave','drop'].forEach(e => zone.addEventListener(e, ev => { zone.classList.remove('border-primary'); }));
zone.addEventListener('drop', ev => {
    ev.preventDefault();
    if (ev.dataTransfer.files.length) { input.files = ev.dataTransfer.files; updateLabel(input.files[0].name); }
});
input.addEventListener('change', () => { if (input.files[0]) updateLabel(input.files[0].name); });
function updateLabel(name) { label.textContent = '📄 ' + name; label.style.display = 'block'; }
</script>

<?php else: ?>
<!-- Preview de viajes parseados -->
<div class="alert alert-info">
    <i class="bi bi-info-circle"></i>
    Se encontraron <strong><?=count($preview)?> viajes</strong> en el archivo.
    Revise la vista previa y confirme la importación.
</div>

<div class="card mb-3">
<div class="card-header bg-secondary text-white fw-bold">Vista Previa — <?=count($preview)?> Viajes</div>
<div class="table-responsive" style="max-height:500px;overflow-y:auto">
<table class="table table-sm table-bordered mb-0" style="font-size:.82rem">
<thead class="table-dark sticky-top">
    <tr><th>Nº Transporte</th><th>Cliente</th><th>Tipo Carga</th><th>Fec. Prog.</th><th>Paradas</th><th>Destino</th><th>Citación Destino</th><th>Pallet CG</th><th>Pallet FR</th></tr>
</thead>
<tbody>
<?php foreach($preview as $v):
    $destino = array_filter($v['paradas'], fn($p) => $p['tipo'] === 'destino');
    $destino = reset($destino);
    $totalCg = array_sum(array_column($v['paradas'], 'pallet_cg'));
    $totalFr = array_sum(array_column($v['paradas'], 'pallet_fr'));
?>
<tr>
    <td class="fw-bold"><?=e($v['nro_transporte'])?></td>
    <td><?=e($v['cliente_nombre'])?></td>
    <td><span class="badge bg-info text-dark"><?=e($v['tipo_carga'])?></span></td>
    <td><?=e($v['fecha_programada']??'')?></td>
    <td><?=count(array_filter($v['paradas'],fn($p)=>$p['tipo']==='carga'))?></td>
    <td><?=e($destino['planta_nombre']??'—')?></td>
    <td><?=e($destino?date('d-m-Y H:i',strtotime($destino['fh_real'])):'—')?></td>
    <td class="text-end"><?=number_format($totalCg,1)?></td>
    <td class="text-end"><?=number_format($totalFr,1)?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>

<form method="post" action="procesar.php">
    <input type="hidden" name="archivo_id" value="<?=$archivoId?>">
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success btn-lg">
            <i class="bi bi-check-circle"></i> Confirmar Importación
        </button>
        <a href="subir.php" class="btn btn-outline-secondary btn-lg">
            <i class="bi bi-x-circle"></i> Cancelar
        </a>
        <a href="../viajes/index.php" class="btn btn-outline-primary btn-lg ms-auto">
            <i class="bi bi-list-ul"></i> Ver Viajes
        </a>
    </div>
</form>
<?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
