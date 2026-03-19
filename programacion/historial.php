<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico']);

$archivos = $pdo->query("
    SELECT ap.*, c.nombre AS cliente_nombre, u.nombre_completo AS usuario_nombre
    FROM archivos_programacion ap
    LEFT JOIN clientes c ON c.id = ap.cliente_id
    LEFT JOIN usuarios u ON u.id = ap.usuario_id
    ORDER BY ap.fecha_subida DESC
    LIMIT 200
")->fetchAll();

pageHead('Historial de Archivos'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-clock-history text-primary"></i> Historial de Archivos Subidos</h4>
    <a href="subir.php" class="btn btn-primary btn-sm"><i class="bi bi-upload"></i> Subir Nuevo</a>
</div>
<div class="card"><div class="table-responsive">
<table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr>
    <th>Fecha Subida</th><th>Archivo Original</th><th>Cliente</th>
    <th>Total</th><th>Importados</th><th>Actualizados</th><th>Estado</th><th>Usuario</th>
</tr></thead>
<tbody>
<?php foreach($archivos as $a):
    $estadoMap = ['pendiente'=>'warning','procesado'=>'success','error'=>'danger'];
    $sc = $estadoMap[$a['estado']] ?? 'secondary';
?>
<tr>
    <td class="small"><?=date('d-m-Y H:i',strtotime($a['fecha_subida']))?></td>
    <td><?=e($a['nombre_original'])?></td>
    <td><?=e($a['cliente_nombre']??'—')?></td>
    <td class="text-center"><?=$a['total_viajes']?></td>
    <td class="text-center text-success fw-bold"><?=$a['viajes_importados']?></td>
    <td class="text-center text-primary"><?=$a['viajes_actualizados']?></td>
    <td><span class="badge bg-<?=$sc?>"><?=ucfirst($a['estado'])?></span>
        <?php if($a['mensaje_error']): ?><i class="bi bi-exclamation-triangle text-danger" title="<?=e($a['mensaje_error'])?>"></i><?php endif; ?>
    </td>
    <td class="small"><?=e($a['usuario_nombre']??'—')?></td>
</tr>
<?php endforeach; ?>
<?php if(!$archivos): ?><tr><td colspan="8" class="text-center text-muted py-3">Sin archivos aún.</td></tr><?php endif; ?>
</tbody></table></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
