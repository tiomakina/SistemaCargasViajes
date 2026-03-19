<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico']);

$msg = $msgType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id     = (int)($_POST['id'] ?? 0);
        $pat    = strtoupper(trim($_POST['patente'] ?? ''));
        $marca  = trim($_POST['marca'] ?? '');
        $modelo = trim($_POST['modelo'] ?? '');
        $anio   = (int)($_POST['anio'] ?? 0) ?: null;
        $color  = trim($_POST['color'] ?? '');
        if (!$pat) { $msg='La patente es obligatoria.'; $msgType='danger'; }
        else {
            if ($id) {
                $pdo->prepare("UPDATE tractos SET patente=?,marca=?,modelo=?,anio=?,color=? WHERE id=?")
                    ->execute([$pat,$marca,$modelo,$anio,$color,$id]);
            } else {
                $pdo->prepare("INSERT INTO tractos (patente,marca,modelo,anio,color) VALUES (?,?,?,?,?)")
                    ->execute([$pat,$marca,$modelo,$anio,$color]);
            }
            $msg='Tracto guardado.'; $msgType='success';
            registrarLog('maestros','guardar_tracto',$pat);
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE tractos SET activo=NOT activo WHERE id=?")->execute([(int)$_POST['id']]);
        $msg='Estado actualizado.'; $msgType='success';
    }
}
$q = trim($_GET['q'] ?? '');
$where = $q ? "WHERE (patente LIKE ? OR marca LIKE ?)" : '';
$params = $q ? ["%$q%","%$q%"] : [];
$rows = $pdo->prepare("SELECT * FROM tractos $where ORDER BY patente");
$rows->execute($params); $rows = $rows->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $e=$pdo->prepare("SELECT * FROM tractos WHERE id=?"); $e->execute([(int)$_GET['edit']]); $edit=$e->fetch(); }

pageHead('Tractos'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-truck-front text-primary"></i> Tractos</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTracto">
        <i class="bi bi-plus-circle"></i> Nuevo Tracto</button>
</div>
<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=e($msg)?></div><?php endif; ?>
<div class="filter-bar d-flex gap-2">
    <form method="get" class="d-flex gap-2"><input class="form-control form-control-sm" name="q" value="<?=e($q)?>" placeholder="Patente / Marca" style="width:200px">
    <button class="btn btn-sm btn-secondary"><i class="bi bi-search"></i></button><a href="tractos.php" class="btn btn-sm btn-outline-secondary">X</a></form>
    <span class="ms-auto text-muted small align-self-center"><?=count($rows)?> registros</span>
</div>
<div class="card"><div class="table-responsive">
<table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr><th>Patente</th><th>Marca</th><th>Modelo</th><th>Año</th><th>Color</th><th>Estado</th><th></th></tr></thead>
<tbody>
<?php foreach ($rows as $r): ?>
<tr>
    <td class="fw-bold"><?=e($r['patente'])?></td><td><?=e($r['marca'])?></td><td><?=e($r['modelo'])?></td>
    <td><?=$r['anio']?:''?></td><td><?=e($r['color'])?></td>
    <td><?=$r['activo']?'<span class="badge bg-success">Activo</span>':'<span class="badge bg-secondary">Inactivo</span>'?></td>
    <td>
        <a href="?edit=<?=$r['id']?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-pencil"></i></a>
        <form method="post" class="d-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>">
        <button class="btn btn-sm btn-outline-secondary py-0 px-1"><i class="bi bi-toggle-<?=$r['activo']?'off':'on'?>"></i></button></form>
    </td>
</tr>
<?php endforeach; ?>
<?php if(!$rows): ?><tr><td colspan="7" class="text-center text-muted py-3">Sin resultados.</td></tr><?php endif; ?>
</tbody></table></div></div>

<div class="modal fade" id="modalTracto" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$edit?$edit['id']:0?>">
<div class="modal-header bg-primary text-white"><h5 class="modal-title"><i class="bi bi-truck-front"></i> <?=$edit?'Editar':'Nuevo'?> Tracto</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label">Patente *</label><input class="form-control text-uppercase" name="patente" value="<?=e($edit['patente']??'')?>" required></div>
    <div class="col-md-6"><label class="form-label">Marca</label><input class="form-control" name="marca" value="<?=e($edit['marca']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Modelo</label><input class="form-control" name="modelo" value="<?=e($edit['modelo']??'')?>"></div>
    <div class="col-md-3"><label class="form-label">Año</label><input class="form-control" name="anio" type="number" min="1990" max="2030" value="<?=e($edit['anio']??'')?>"></div>
    <div class="col-md-3"><label class="form-label">Color</label><input class="form-control" name="color" value="<?=e($edit['color']??'')?>"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
<button type="submit" class="btn btn-primary">Guardar</button></div>
</form></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($edit): ?><script>new bootstrap.Modal(document.getElementById('modalTracto')).show();</script><?php endif; ?>
</div><?php mostrarFooter(); ?>
</body></html>
