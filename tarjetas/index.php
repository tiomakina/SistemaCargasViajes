<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico','operador']);

$filtro = $_GET['filtro'] ?? 'pendientes';

$where = match($filtro) {
    'pendientes'  => 'te.entregada=1 AND te.devuelta=0',
    'entregadas'  => 'te.entregada=1',
    'devueltas'   => 'te.devuelta=1',
    default       => '1=1'
};

$tarjetas = $pdo->query("
    SELECT te.*,
           v.nro_transporte, v.estado AS viaje_estado,
           c.nombre AS cliente_nombre,
           pt.nombre AS personal_nombre
    FROM tarjetas_emergencia te
    JOIN viajes v             ON v.id  = te.viaje_id
    LEFT JOIN clientes c      ON c.id  = v.cliente_id
    LEFT JOIN personal_trafico pt ON pt.id = te.personal_trafico_id
    WHERE $where
    ORDER BY te.created_at DESC
    LIMIT 300
")->fetchAll();

// Resumen
$pendientes = $pdo->query("SELECT COUNT(*) FROM tarjetas_emergencia WHERE entregada=1 AND devuelta=0")->fetchColumn();

pageHead('Control Tarjetas de Emergencia'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-credit-card-2-front text-primary"></i> Control de Tarjetas de Emergencia
        <?php if($pendientes): ?><span class="badge bg-warning text-dark"><?=$pendientes?> pendiente<?=$pendientes>1?'s':''?></span><?php endif; ?>
    </h4>
</div>

<?php if($pendientes): ?>
<div class="alert alert-warning">
    <i class="bi bi-exclamation-triangle-fill"></i>
    <strong><?=$pendientes?> tarjeta<?=$pendientes>1?'s':''?></strong> entregada<?=$pendientes>1?'s':''?> y pendiente<?=$pendientes>1?'s':''?> de devolución.
</div>
<?php endif; ?>

<!-- Filtros -->
<div class="filter-bar d-flex gap-2 mb-3">
    <a href="?filtro=pendientes" class="btn btn-sm btn-<?=$filtro==='pendientes'?'warning':'outline-warning'?>">
        <i class="bi bi-clock"></i> Pendientes
    </a>
    <a href="?filtro=entregadas" class="btn btn-sm btn-<?=$filtro==='entregadas'?'primary':'outline-primary'?>">
        <i class="bi bi-credit-card-2-front"></i> Entregadas
    </a>
    <a href="?filtro=devueltas" class="btn btn-sm btn-<?=$filtro==='devueltas'?'success':'outline-success'?>">
        <i class="bi bi-check-circle"></i> Devueltas
    </a>
    <a href="?filtro=todos" class="btn btn-sm btn-<?=$filtro==='todos'?'secondary':'outline-secondary'?>">
        Todas
    </a>
</div>

<div class="card"><div class="table-responsive">
<table class="table table-hover table-sm mb-0">
<thead class="table-dark"><tr>
    <th>Viaje</th><th>Cliente</th><th>Nº Tarjeta</th><th>Personal Tráfico</th>
    <th>Fecha Entrega</th><th>Monto</th><th>Estado</th><th>Fecha Dev.</th><th></th>
</tr></thead>
<tbody>
<?php foreach($tarjetas as $t): ?>
<tr <?=$t['entregada']&&!$t['devuelta']?'class="table-warning"':''?>>
    <td><a href="../viajes/ver.php?id=<?=$t['viaje_id']?>" class="fw-bold"><?=e($t['nro_transporte'])?></a></td>
    <td><?=e($t['cliente_nombre']??'—')?></td>
    <td><?=e($t['numero_tarjeta']??'—')?></td>
    <td><?=e($t['personal_nombre']??'—')?></td>
    <td><?=$t['fecha_entrega']?date('d-m-Y H:i',strtotime($t['fecha_entrega'])):'—'?></td>
    <td><?=$t['monto_autorizado']?formatMoneda($t['monto_autorizado']):'—'?></td>
    <td>
        <?php if($t['devuelta']): ?>
            <span class="badge bg-success">Devuelta</span>
        <?php elseif($t['entregada']): ?>
            <span class="badge bg-warning text-dark">Pendiente devolución</span>
        <?php else: ?>
            <span class="badge bg-secondary">No entregada</span>
        <?php endif; ?>
    </td>
    <td><?=$t['fecha_devolucion']?date('d-m-Y H:i',strtotime($t['fecha_devolucion'])):'—'?></td>
    <td>
        <a href="gestionar.php?viaje_id=<?=$t['viaje_id']?>" class="btn btn-sm btn-outline-primary py-0 px-1">
            <i class="bi bi-pencil"></i>
        </a>
    </td>
</tr>
<?php endforeach; ?>
<?php if(!$tarjetas): ?><tr><td colspan="9" class="text-center text-muted py-3">Sin tarjetas con el filtro seleccionado.</td></tr><?php endif; ?>
</tbody></table></div></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
