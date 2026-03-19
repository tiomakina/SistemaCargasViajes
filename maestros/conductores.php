<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin();
checkRol(['admin','trafico']);

$msg = $msgType = '';

// ── Operaciones POST ──────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id      = (int)($_POST['id'] ?? 0);
        $nombre  = trim($_POST['nombre'] ?? '');
        $rut     = trim($_POST['rut'] ?? '');
        $tel     = trim($_POST['telefono'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $lic     = trim($_POST['licencia'] ?? '');
        $fvenc   = $_POST['fecha_venc_licencia'] ?: null;
        $obs     = trim($_POST['observaciones'] ?? '');

        if (!$nombre) { $msg = 'El nombre es obligatorio.'; $msgType = 'danger'; }
        else {
            if ($id) {
                $pdo->prepare("UPDATE conductores SET nombre=?,rut=?,telefono=?,email=?,licencia=?,fecha_venc_licencia=?,observaciones=? WHERE id=?")
                    ->execute([$nombre,$rut,$tel,$email,$lic,$fvenc,$obs,$id]);
                $msg = 'Conductor actualizado.'; $msgType = 'success';
                registrarLog('maestros', 'editar_conductor', "ID $id: $nombre");
            } else {
                $pdo->prepare("INSERT INTO conductores (nombre,rut,telefono,email,licencia,fecha_venc_licencia,observaciones) VALUES (?,?,?,?,?,?,?)")
                    ->execute([$nombre,$rut,$tel,$email,$lic,$fvenc,$obs]);
                $msg = 'Conductor creado.'; $msgType = 'success';
                registrarLog('maestros', 'crear_conductor', $nombre);
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE conductores SET activo = NOT activo WHERE id=?")->execute([$id]);
        $msg = 'Estado actualizado.'; $msgType = 'success';
    }
}

// ── Datos ─────────────────────────────────────────────────────────────────────
$search    = trim($_GET['q'] ?? '');
$showInact = isset($_GET['inactivos']);
$cond      = $showInact ? '' : 'WHERE activo=1';
$params    = [];
if ($search) {
    $cond = $showInact ? 'WHERE' : 'AND';
    $cond .= ($showInact ? ' ' : ' ') . "(nombre LIKE ? OR rut LIKE ?)";
    $params = ["%$search%", "%$search%"];
    if (!$showInact) $cond = 'WHERE activo=1 AND (nombre LIKE ? OR rut LIKE ?)';
}
$stmt = $pdo->prepare("SELECT * FROM conductores $cond ORDER BY nombre");
$stmt->execute($params);
$conductores = $stmt->fetchAll();

// Conductor a editar
$edit = null;
if (isset($_GET['edit'])) {
    $stmt2 = $pdo->prepare("SELECT * FROM conductores WHERE id=?");
    $stmt2->execute([(int)$_GET['edit']]);
    $edit = $stmt2->fetch();
}

pageHead('Conductores');
mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0"><i class="bi bi-people text-primary"></i> Conductores</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalConductor">
        <i class="bi bi-plus-circle"></i> Nuevo Conductor
    </button>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?= e($msg) ?></div>
<?php endif; ?>

<!-- Filtros -->
<div class="filter-bar d-flex gap-2 flex-wrap">
    <form method="get" class="d-flex gap-2 flex-wrap align-items-center">
        <input class="form-control form-control-sm" name="q" placeholder="Buscar nombre / RUT" value="<?= e($search) ?>" style="width:220px">
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="inactivos" id="chkInact" <?= $showInact ? 'checked' : '' ?> onchange="this.form.submit()">
            <label class="form-check-label" for="chkInact">Mostrar inactivos</label>
        </div>
        <button class="btn btn-sm btn-secondary"><i class="bi bi-search"></i> Buscar</button>
        <a href="conductores.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>
    <span class="ms-auto text-muted small align-self-center"><?= count($conductores) ?> registros</span>
</div>

<div class="card">
<div class="table-responsive">
<table class="table table-hover table-sm mb-0">
    <thead class="table-dark">
        <tr>
            <th>Nombre</th><th>RUT</th><th>Teléfono</th><th>Licencia</th><th>Venc. Licencia</th><th>Estado</th><th></th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($conductores as $c): ?>
    <?php
        $venc = $c['fecha_venc_licencia'];
        $vencClass = '';
        if ($venc) {
            $dias = (strtotime($venc) - time()) / 86400;
            if ($dias < 0) $vencClass = 'table-danger';
            elseif ($dias < 30) $vencClass = 'table-warning';
        }
    ?>
    <tr class="<?= $vencClass ?>">
        <td><?= e($c['nombre']) ?></td>
        <td><?= e($c['rut']) ?></td>
        <td><?= e($c['telefono']) ?></td>
        <td><?= e($c['licencia']) ?></td>
        <td><?= $venc ? date('d-m-Y', strtotime($venc)) : '—' ?></td>
        <td><?= $c['activo'] ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
        <td>
            <a href="?edit=<?= $c['id'] ?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-1"><i class="bi bi-pencil"></i></a>
            <form method="post" class="d-inline">
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= $c['id'] ?>">
                <button class="btn btn-xs btn-outline-<?= $c['activo'] ? 'secondary' : 'success' ?> btn-sm py-0 px-1">
                    <i class="bi bi-<?= $c['activo'] ? 'toggle-off' : 'toggle-on' ?>"></i>
                </button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$conductores): ?><tr><td colspan="7" class="text-center text-muted py-3">Sin resultados.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
</div>

<!-- Modal Crear/Editar -->
<div class="modal fade" id="modalConductor" tabindex="-1">
<div class="modal-dialog">
<form method="post" class="modal-content">
<input type="hidden" name="action" value="save">
<input type="hidden" name="id" value="<?= $edit ? $edit['id'] : 0 ?>">
<div class="modal-header bg-primary text-white">
    <h5 class="modal-title"><i class="bi bi-person-plus"></i> <?= $edit ? 'Editar' : 'Nuevo' ?> Conductor</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Nombre completo *</label>
        <input class="form-control" name="nombre" value="<?= e($edit['nombre'] ?? '') ?>" required></div>
    <div class="col-md-6"><label class="form-label">RUT</label>
        <input class="form-control" name="rut" value="<?= e($edit['rut'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label">Teléfono</label>
        <input class="form-control" name="telefono" value="<?= e($edit['telefono'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label">Email</label>
        <input class="form-control" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>"></div>
    <div class="col-md-6"><label class="form-label">Nº Licencia</label>
        <input class="form-control" name="licencia" value="<?= e($edit['licencia'] ?? '') ?>"></div>
    <div class="col-12"><label class="form-label">Venc. Licencia</label>
        <input class="form-control" type="date" name="fecha_venc_licencia" value="<?= e($edit['fecha_venc_licencia'] ?? '') ?>"></div>
    <div class="col-12"><label class="form-label">Observaciones</label>
        <textarea class="form-control" name="observaciones" rows="2"><?= e($edit['observaciones'] ?? '') ?></textarea></div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
    <button type="submit" class="btn btn-primary">Guardar</button>
</div>
</form>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($edit): ?>
<script>new bootstrap.Modal(document.getElementById('modalConductor')).show();</script>
<?php endif; ?>
</div>
<?php mostrarFooter(); ?>
</body></html>
