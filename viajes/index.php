<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin();

// Flash message desde redirecciones
if (!empty($_SESSION['flash'])) {
    $flashMsg  = $_SESSION['flash']['msg'];
    $flashType = $_SESSION['flash']['type'];
    unset($_SESSION['flash']);
}

// ── Filtros ────────────────────────────────────────────────────────────────────
$filtros = [
    'estado'     => $_GET['estado']      ?? '',
    'cliente_id' => (int)($_GET['cliente_id'] ?? 0),
    'conductor'  => trim($_GET['conductor']   ?? ''),
    'tracto'     => trim($_GET['tracto']      ?? ''),
    'fecha_desde'=> $_GET['fecha_desde']  ?? '',
    'fecha_hasta'=> $_GET['fecha_hasta']  ?? '',
    'q'          => trim($_GET['q']       ?? ''),
];

$where  = ['1=1'];
$params = [];

if ($filtros['estado']) {
    $where[] = 'v.estado = ?'; $params[] = $filtros['estado'];
}
if ($filtros['cliente_id']) {
    $where[] = 'v.cliente_id = ?'; $params[] = $filtros['cliente_id'];
}
if ($filtros['conductor']) {
    $where[] = 'co.nombre LIKE ?'; $params[] = '%'.$filtros['conductor'].'%';
}
if ($filtros['tracto']) {
    $where[] = 't.patente LIKE ?'; $params[] = '%'.$filtros['tracto'].'%';
}
if ($filtros['fecha_desde']) {
    $where[] = 'v.fecha_programada >= ?'; $params[] = $filtros['fecha_desde'];
}
if ($filtros['fecha_hasta']) {
    $where[] = 'v.fecha_programada <= ?'; $params[] = $filtros['fecha_hasta'];
}
if ($filtros['q']) {
    $where[] = '(v.nro_transporte LIKE ? OR c.nombre LIKE ?)';
    $params[] = '%'.$filtros['q'].'%'; $params[] = '%'.$filtros['q'].'%';
}

$whereStr = implode(' AND ', $where);

// Paginación
$perPage = 30;
$page    = max(1, (int)($_GET['page'] ?? 1));
$stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM viajes v
    LEFT JOIN clientes c     ON c.id  = v.cliente_id
    LEFT JOIN conductores co ON co.id = v.conductor_id
    LEFT JOIN tractos t      ON t.id  = v.tracto_id
    WHERE $whereStr");
$stmtCnt->execute($params);
$total = (int)$stmtCnt->fetchColumn();
$pag   = paginate($total, $perPage, $page);

$stmt = $pdo->prepare("
    SELECT v.*, c.nombre AS cliente_nombre,
           co.nombre AS conductor_nombre,
           t.patente AS tracto_patente,
           s.patente AS semiremolque_patente,
           pt.nombre AS personal_trafico_nombre,
           (SELECT vp.planta_nombre FROM viaje_paradas vp WHERE vp.viaje_id=v.id AND vp.tipo='destino' LIMIT 1) AS destino_nombre,
           (SELECT vp.fh_real FROM viaje_paradas vp WHERE vp.viaje_id=v.id AND vp.tipo='destino' LIMIT 1) AS destino_fh,
           (SELECT COUNT(*) FROM tarjetas_emergencia te WHERE te.viaje_id=v.id AND te.entregada=1 AND te.devuelta=0) AS tarjeta_pendiente
    FROM viajes v
    LEFT JOIN clientes c           ON c.id  = v.cliente_id
    LEFT JOIN conductores co       ON co.id = v.conductor_id
    LEFT JOIN tractos t            ON t.id  = v.tracto_id
    LEFT JOIN semiremolques s      ON s.id  = v.semiremolque_id
    LEFT JOIN personal_trafico pt  ON pt.id = v.personal_trafico_id
    WHERE $whereStr
    ORDER BY v.fecha_programada DESC, v.nro_transporte
    LIMIT {$pag['por_pagina']} OFFSET {$pag['offset']}
");
$stmt->execute($params);
$viajes = $stmt->fetchAll();

$clientes = getClientesActivos($pdo);

pageHead('Viajes'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">

<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h4 class="mb-0"><i class="bi bi-calendar3 text-primary"></i> Programa de Cargas
        <span class="badge bg-secondary"><?=$total?></span>
    </h4>
    <div class="d-flex gap-2">
        <?php if(in_array($_SESSION['rol'],['admin','trafico'])): ?>
        <a href="../programacion/subir.php" class="btn btn-success btn-sm">
            <i class="bi bi-upload"></i> Subir Archivo
        </a>
        <a href="nuevo.php" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle"></i> Nuevo Manual
        </a>
        <?php endif; ?>
        <a href="../informes/general.php?export=excel&<?=http_build_query($filtros)?>" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-excel"></i> Exportar
        </a>
    </div>
</div>

<?php if (!empty($flashMsg)): ?>
<div class="alert alert-<?=$flashType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=$flashMsg?></div>
<?php endif; ?>

<!-- Filtros -->
<div class="filter-bar">
<form method="get" class="row g-2 align-items-end">
    <div class="col-md-2">
        <label class="form-label form-label-sm mb-1">Estado</label>
        <select class="form-select form-select-sm" name="estado">
            <option value="">Todos</option>
            <?php foreach(getEstadosViaje() as $est): ?>
            <option value="<?=$est?>" <?=$filtros['estado']===$est?'selected':''?>><?=getEstadoLabel($est)?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label form-label-sm mb-1">Cliente</label>
        <select class="form-select form-select-sm" name="cliente_id">
            <option value="">Todos</option>
            <?php foreach($clientes as $c): ?><option value="<?=$c['id']?>" <?=$filtros['cliente_id']==$c['id']?'selected':''?>><?=e($c['nombre'])?></option><?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label form-label-sm mb-1">Desde</label>
        <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?=e($filtros['fecha_desde'])?>">
    </div>
    <div class="col-md-2">
        <label class="form-label form-label-sm mb-1">Hasta</label>
        <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?=e($filtros['fecha_hasta'])?>">
    </div>
    <div class="col-md-2">
        <label class="form-label form-label-sm mb-1">Buscar</label>
        <input type="text" class="form-control form-control-sm" name="q" placeholder="Nº transporte / cliente" value="<?=e($filtros['q'])?>">
    </div>
    <div class="col-md-2 d-flex gap-1">
        <button class="btn btn-sm btn-secondary flex-grow-1"><i class="bi bi-search"></i> Filtrar</button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">✕</a>
    </div>
</form>
</div>

<!-- Tabla -->
<div class="card">
<div class="table-responsive">
<table class="table table-hover table-sm mb-0" style="font-size:.83rem">
<thead class="table-dark">
    <tr>
        <th>Nº Transporte</th>
        <th>Cliente</th>
        <th>Destino</th>
        <th>Llegada Destino</th>
        <th>Tipo</th>
        <th>Tracto</th>
        <th>Semiremolque</th>
        <th>Conductor</th>
        <th>Tráfico</th>
        <th>Estado</th>
        <th>Tarjeta</th>
        <th></th>
    </tr>
</thead>
<tbody>
<?php foreach($viajes as $v): ?>
<tr>
    <td class="fw-bold">
        <?=e($v['nro_transporte'])?>
        <?php if($v['origen_manual']): ?><span class="badge bg-secondary" title="Ingresado manualmente">M</span><?php endif; ?>
    </td>
    <td><?=e($v['cliente_nombre']??'—')?></td>
    <td><?=e($v['destino_nombre']??'—')?></td>
    <td class="small"><?=$v['destino_fh']?date('d-m H:i',strtotime($v['destino_fh'])):'—'?></td>
    <td><span class="badge bg-info text-dark"><?=e($v['tipo_carga']??'—')?></span></td>
    <td><?=$v['tracto_patente']?'<span class="badge bg-dark">'.$v['tracto_patente'].'</span>':'<span class="text-muted">—</span>'?></td>
    <td><?=$v['semiremolque_patente']?'<span class="badge bg-secondary">'.$v['semiremolque_patente'].'</span>':'<span class="text-muted">—</span>'?></td>
    <td><?=e($v['conductor_nombre']??'—')?></td>
    <td class="small"><?=e($v['personal_trafico_nombre']??'—')?></td>
    <td><?=getEstadoBadge($v['estado'])?></td>
    <td class="text-center">
        <?php if($v['tarjeta_pendiente']): ?>
        <span class="badge bg-warning text-dark" title="Tarjeta entregada, pendiente devolución"><i class="bi bi-credit-card-2-front"></i></span>
        <?php else: ?>
        <span class="text-muted small">—</span>
        <?php endif; ?>
    </td>
    <td>
        <a href="ver.php?id=<?=$v['id']?>" class="btn btn-xs btn-outline-primary btn-sm py-0 px-1" title="Ver detalle"><i class="bi bi-eye"></i></a>
        <?php if(in_array($_SESSION['rol'],['admin','trafico','operador'])): ?>
        <a href="editar.php?id=<?=$v['id']?>" class="btn btn-xs btn-outline-warning btn-sm py-0 px-1" title="Editar"><i class="bi bi-pencil"></i></a>
        <?php endif; ?>
        <a href="imprimir.php?id=<?=$v['id']?>" target="_blank" class="btn btn-xs btn-outline-secondary btn-sm py-0 px-1" title="Imprimir"><i class="bi bi-printer"></i></a>
    </td>
</tr>
<?php endforeach; ?>
<?php if(!$viajes): ?>
<tr><td colspan="12" class="text-center text-muted py-4">
    No hay viajes con los filtros seleccionados.
    <?php if($_SESSION['rol']!=='consulta'): ?><a href="../programacion/subir.php">Subir archivo de programación</a><?php endif; ?>
</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
</div>

<!-- Paginación -->
<?php if($pag['total_paginas'] > 1): ?>
<nav class="mt-3">
<ul class="pagination pagination-sm justify-content-center">
    <li class="page-item <?=$page<=1?'disabled':''?>">
        <a class="page-link" href="?<?=http_build_query(array_merge($filtros,['page'=>$page-1]))?>">«</a></li>
    <?php for($i=max(1,$page-2);$i<=min($pag['total_paginas'],$page+2);$i++): ?>
    <li class="page-item <?=$i==$page?'active':''?>">
        <a class="page-link" href="?<?=http_build_query(array_merge($filtros,['page'=>$i]))?>"><?=$i?></a></li>
    <?php endfor; ?>
    <li class="page-item <?=$page>=$pag['total_paginas']?'disabled':''?>">
        <a class="page-link" href="?<?=http_build_query(array_merge($filtros,['page'=>$page+1]))?>">»</a></li>
</ul>
</nav>
<?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
