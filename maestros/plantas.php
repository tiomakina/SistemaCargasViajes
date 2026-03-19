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
        $id      = (int)($_POST['id'] ?? 0);
        $nombre  = trim($_POST['nombre'] ?? '');
        $tipo    = $_POST['tipo'] ?? 'ambos';
        $ciudad  = trim($_POST['ciudad'] ?? '');
        $region  = trim($_POST['region'] ?? '');
        $dir     = trim($_POST['direccion'] ?? '');
        if (!$nombre) { $msg='El nombre es obligatorio.'; $msgType='danger'; }
        else {
            if ($id) {
                $pdo->prepare("UPDATE plantas SET nombre=?,tipo=?,ciudad=?,region=?,direccion=? WHERE id=?")
                    ->execute([$nombre,$tipo,$ciudad,$region,$dir,$id]);
            } else {
                $pdo->prepare("INSERT INTO plantas (nombre,tipo,ciudad,region,direccion) VALUES (?,?,?,?,?)")
                    ->execute([$nombre,$tipo,$ciudad,$region,$dir]);
            }
            $msg='Planta/Destino guardado.'; $msgType='success';
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE plantas SET activo=NOT activo WHERE id=?")->execute([(int)$_POST['id']]);
        $msg='Estado actualizado.'; $msgType='success';
    }
}
$q = trim($_GET['q'] ?? '');
$tipoFiltro = $_GET['tipo'] ?? '';
$cond = 'WHERE 1=1';
$params = [];
if ($q) { $cond .= ' AND nombre LIKE ?'; $params[] = "%$q%"; }
if ($tipoFiltro) { $cond .= ' AND tipo = ?'; $params[] = $tipoFiltro; }
$rows = $pdo->prepare("SELECT * FROM plantas $cond ORDER BY nombre");
$rows->execute($params); $rows = $rows->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $e=$pdo->prepare("SELECT * FROM plantas WHERE id=?"); $e->execute([(int)$_GET['edit']]); $edit=$e->fetch(); }
$tipos = ['carga'=>'Carga','destino'=>'Destino','ambos'=>'Ambos'];

pageHead('Plantas y Destinos'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-building text-primary"></i> Plantas y Destinos</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPlanta"><i class="bi bi-plus-circle"></i> Nueva</button>
</div>
<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=e($msg)?></div><?php endif; ?>
<div class="filter-bar d-flex gap-2 flex-wrap">
    <form method="get" class="d-flex gap-2">
        <input class="form-control form-control-sm" name="q" value="<?=e($q)?>" placeholder="Buscar nombre" style="width:200px">
        <select class="form-select form-select-sm" name="tipo" style="width:130px">
            <option value="">Todos los tipos</option>
            <?php foreach($tipos as $k=>$v): ?><option value="<?=$k?>" <?=$tipoFiltro===$k?'selected':''?>><?=$v?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-secondary"><i class="bi bi-search"></i></button>
        <a href="plantas.php" class="btn btn-sm btn-outline-secondary">X</a>
    </form>
    <span class="ms-auto text-muted small align-self-center"><?=count($rows)?> registros</span>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr><th>Nombre</th><th>Tipo</th><th>Ciudad</th><th>Región</th><th>Estado</th><th></th></tr></thead>
<tbody>
<?php foreach($rows as $r): ?>
<tr>
    <td><?=e($r['nombre'])?></td>
    <td><?php
        $tbadge = ['carga'=>'warning','destino'=>'primary','ambos'=>'info'];
        echo '<span class="badge bg-'.($tbadge[$r['tipo']]??'secondary').'">'.$tipos[$r['tipo']].'</span>';
    ?></td>
    <td><?=e($r['ciudad'])?></td><td><?=e($r['region'])?></td>
    <td><?=$r['activo']?'<span class="badge bg-success">Activo</span>':'<span class="badge bg-secondary">Inactivo</span>'?></td>
    <td>
        <a href="?edit=<?=$r['id']?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-pencil"></i></a>
        <form method="post" class="d-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>">
        <button class="btn btn-sm btn-outline-secondary py-0 px-1"><i class="bi bi-toggle-<?=$r['activo']?'off':'on'?>"></i></button></form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>

<div class="modal fade" id="modalPlanta" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$edit?$edit['id']:0?>">
<div class="modal-header bg-primary text-white"><h5 class="modal-title"><i class="bi bi-building"></i> <?=$edit?'Editar':'Nueva'?> Planta/Destino</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Nombre *</label><input class="form-control" name="nombre" value="<?=e($edit['nombre']??'')?>" required></div>
    <div class="col-md-4"><label class="form-label">Tipo</label>
    <select class="form-select" name="tipo">
    <?php foreach($tipos as $k=>$v): ?><option value="<?=$k?>" <?=($edit['tipo']??'ambos')===$k?'selected':''?>><?=$v?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-8"><label class="form-label">Ciudad</label><input class="form-control" name="ciudad" value="<?=e($edit['ciudad']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Región</label><input class="form-control" name="region" value="<?=e($edit['region']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Dirección</label><input class="form-control" name="direccion" value="<?=e($edit['direccion']??'')?>"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
<button type="submit" class="btn btn-primary">Guardar</button></div>
</form></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if($edit): ?><script>new bootstrap.Modal(document.getElementById('modalPlanta')).show();</script><?php endif; ?>
</div><?php mostrarFooter(); ?></body></html>
