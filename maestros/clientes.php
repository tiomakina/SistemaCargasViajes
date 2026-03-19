<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin']);

$msg = $msgType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id      = (int)($_POST['id'] ?? 0);
        $nombre  = trim($_POST['nombre'] ?? '');
        $rut     = trim($_POST['rut'] ?? '');
        $contacto= trim($_POST['contacto'] ?? '');
        $email   = trim($_POST['email'] ?? '');
        $tel     = trim($_POST['telefono'] ?? '');
        if (!$nombre) { $msg='El nombre es obligatorio.'; $msgType='danger'; }
        else {
            if ($id) {
                $pdo->prepare("UPDATE clientes SET nombre=?,rut=?,contacto=?,email=?,telefono=? WHERE id=?")
                    ->execute([$nombre,$rut,$contacto,$email,$tel,$id]);
            } else {
                $pdo->prepare("INSERT INTO clientes (nombre,rut,contacto,email,telefono) VALUES (?,?,?,?,?)")
                    ->execute([$nombre,$rut,$contacto,$email,$tel]);
            }
            $msg='Cliente guardado.'; $msgType='success';
        }
    } elseif ($action === 'toggle') {
        $pdo->prepare("UPDATE clientes SET activo=NOT activo WHERE id=?")->execute([(int)$_POST['id']]);
        $msg='Estado actualizado.'; $msgType='success';
    }
}
$rows = $pdo->query("SELECT * FROM clientes ORDER BY nombre")->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $e=$pdo->prepare("SELECT * FROM clientes WHERE id=?"); $e->execute([(int)$_GET['edit']]); $edit=$e->fetch(); }

pageHead('Clientes'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-briefcase text-primary"></i> Clientes</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalCliente"><i class="bi bi-plus-circle"></i> Nuevo Cliente</button>
</div>
<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=e($msg)?></div><?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr><th>Nombre</th><th>RUT</th><th>Contacto</th><th>Email</th><th>Teléfono</th><th>Estado</th><th></th></tr></thead>
<tbody>
<?php foreach($rows as $r): ?>
<tr>
    <td class="fw-bold"><?=e($r['nombre'])?></td><td><?=e($r['rut'])?></td><td><?=e($r['contacto'])?></td>
    <td><?=e($r['email'])?></td><td><?=e($r['telefono'])?></td>
    <td><?=$r['activo']?'<span class="badge bg-success">Activo</span>':'<span class="badge bg-secondary">Inactivo</span>'?></td>
    <td>
        <a href="?edit=<?=$r['id']?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-pencil"></i></a>
        <form method="post" class="d-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>">
        <button class="btn btn-sm btn-outline-secondary py-0 px-1"><i class="bi bi-toggle-<?=$r['activo']?'off':'on'?>"></i></button></form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>

<div class="modal fade" id="modalCliente" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$edit?$edit['id']:0?>">
<div class="modal-header bg-primary text-white"><h5 class="modal-title">Cliente</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Nombre *</label><input class="form-control" name="nombre" value="<?=e($edit['nombre']??'')?>" required></div>
    <div class="col-md-6"><label class="form-label">RUT</label><input class="form-control" name="rut" value="<?=e($edit['rut']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Contacto</label><input class="form-control" name="contacto" value="<?=e($edit['contacto']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?=e($edit['email']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Teléfono</label><input class="form-control" name="telefono" value="<?=e($edit['telefono']??'')?>"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
<button type="submit" class="btn btn-primary">Guardar</button></div>
</form></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if($edit): ?><script>new bootstrap.Modal(document.getElementById('modalCliente')).show();</script><?php endif; ?>
</div><?php mostrarFooter(); ?></body></html>
