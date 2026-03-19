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
        $id     = (int)($_POST['id'] ?? 0);
        $uname  = trim($_POST['username'] ?? '');
        $nombre = trim($_POST['nombre_completo'] ?? '');
        $email  = trim($_POST['email'] ?? '');
        $rol    = $_POST['rol'] ?? 'operador';
        $pass   = $_POST['password'] ?? '';

        if (!$uname || !$nombre) { $msg='Usuario y nombre son obligatorios.'; $msgType='danger'; }
        else {
            if ($id) {
                if ($pass) {
                    $pdo->prepare("UPDATE usuarios SET username=?,nombre_completo=?,email=?,rol=?,password=? WHERE id=?")
                        ->execute([$uname,$nombre,$email,$rol,password_hash($pass,PASSWORD_DEFAULT),$id]);
                } else {
                    $pdo->prepare("UPDATE usuarios SET username=?,nombre_completo=?,email=?,rol=? WHERE id=?")
                        ->execute([$uname,$nombre,$email,$rol,$id]);
                }
                $msg='Usuario actualizado.'; $msgType='success';
            } else {
                if (!$pass) { $msg='La contraseña es obligatoria para nuevo usuario.'; $msgType='danger'; }
                else {
                    $pdo->prepare("INSERT INTO usuarios (username,password,nombre_completo,email,rol) VALUES (?,?,?,?,?)")
                        ->execute([$uname,password_hash($pass,PASSWORD_DEFAULT),$nombre,$email,$rol]);
                    $msg='Usuario creado.'; $msgType='success';
                }
            }
        }
    } elseif ($action === 'toggle') {
        $id = (int)$_POST['id'];
        if ($id != $_SESSION['user_id']) {
            $pdo->prepare("UPDATE usuarios SET activo=NOT activo WHERE id=?")->execute([$id]);
            $msg='Estado actualizado.'; $msgType='success';
        } else {
            $msg='No puede desactivarse a sí mismo.'; $msgType='warning';
        }
    }
}
$rows = $pdo->query("SELECT id,username,nombre_completo,email,rol,activo,ultimo_login FROM usuarios ORDER BY nombre_completo")->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $e=$pdo->prepare("SELECT * FROM usuarios WHERE id=?"); $e->execute([(int)$_GET['edit']]); $edit=$e->fetch(); }

$roles = ['admin'=>'Administrador','trafico'=>'Tráfico','operador'=>'Operador','consulta'=>'Consulta'];

pageHead('Usuarios'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-person-gear text-primary"></i> Usuarios del Sistema</h4>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalUsuario"><i class="bi bi-plus-circle"></i> Nuevo Usuario</button>
</div>
<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=e($msg)?></div><?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr><th>Usuario</th><th>Nombre</th><th>Email</th><th>Rol</th><th>Último Login</th><th>Estado</th><th></th></tr></thead>
<tbody>
<?php foreach($rows as $r): ?>
<tr>
    <td class="fw-bold"><i class="bi bi-person-circle me-1"></i><?=e($r['username'])?></td>
    <td><?=e($r['nombre_completo'])?></td>
    <td><?=e($r['email'])?></td>
    <td><span class="badge bg-primary"><?=$roles[$r['rol']]??$r['rol']?></span></td>
    <td class="small text-muted"><?=$r['ultimo_login']?date('d-m-Y H:i',strtotime($r['ultimo_login'])):'—'?></td>
    <td><?=$r['activo']?'<span class="badge bg-success">Activo</span>':'<span class="badge bg-secondary">Inactivo</span>'?></td>
    <td>
        <a href="?edit=<?=$r['id']?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-pencil"></i></a>
        <?php if ($r['id'] != $_SESSION['user_id']): ?>
        <form method="post" class="d-inline"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?=$r['id']?>">
        <button class="btn btn-sm btn-outline-secondary py-0 px-1"><i class="bi bi-toggle-<?=$r['activo']?'off':'on'?>"></i></button></form>
        <?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div></div>

<div class="modal fade" id="modalUsuario" tabindex="-1"><div class="modal-dialog"><form method="post" class="modal-content">
<input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?=$edit?$edit['id']:0?>">
<div class="modal-header bg-primary text-white"><h5 class="modal-title"><i class="bi bi-person-gear"></i> <?=$edit?'Editar':'Nuevo'?> Usuario</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<div class="modal-body row g-3">
    <div class="col-md-6"><label class="form-label">Username *</label><input class="form-control" name="username" value="<?=e($edit['username']??'')?>" required></div>
    <div class="col-md-6"><label class="form-label">Rol</label>
    <select class="form-select" name="rol">
    <?php foreach($roles as $k=>$v): ?><option value="<?=$k?>" <?=($edit['rol']??'operador')===$k?'selected':''?>><?=$v?></option><?php endforeach; ?>
    </select></div>
    <div class="col-12"><label class="form-label">Nombre completo *</label><input class="form-control" name="nombre_completo" value="<?=e($edit['nombre_completo']??'')?>" required></div>
    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="<?=e($edit['email']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Contraseña <?=$edit?'(dejar vacío = no cambiar)':' *'?></label>
    <input class="form-control" type="password" name="password" <?=$edit?'':'required'?>></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
<button type="submit" class="btn btn-primary">Guardar</button></div>
</form></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php if($edit): ?><script>new bootstrap.Modal(document.getElementById('modalUsuario')).show();</script><?php endif; ?>
</div><?php mostrarFooter(); ?></body></html>
