<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin();

$id = (int)($_GET['id'] ?? 0);
$viaje = getViaje($pdo, $id);
if (!$viaje) { header('Location: index.php'); exit(); }

$paradas = getViajeParadas($pdo, $id);
$tarjeta = getTarjetaViaje($pdo, $id);

pageHead('Detalle Viaje', true); mostrarMenu();
?>
<div class="content-wrapper container-fluid">

<!-- Print header (solo visible al imprimir) -->
<div class="print-header text-center mb-3">
    <h4>TRANSPORTES LASAMA LTDA.</h4>
    <h5>HOJA DE VIAJE</h5>
</div>

<div class="d-flex justify-content-between align-items-center mb-3 no-print flex-wrap gap-2">
    <h4><i class="bi bi-file-earmark-text text-primary"></i>
        Viaje <strong><?=e($viaje['nro_transporte'])?></strong>
        <?=getEstadoBadge($viaje['estado'])?>
    </h4>
    <div class="d-flex gap-2">
        <?php if(in_array($_SESSION['rol'],['admin','trafico','operador'])): ?>
        <a href="editar.php?id=<?=$id?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i> Editar</a>
        <?php endif; ?>
        <a href="imprimir.php?id=<?=$id?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Imprimir</a>
        <a href="index.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<div class="row g-3">

<!-- Info principal -->
<div class="col-lg-6">
<div class="card h-100">
<div class="card-header bg-primary text-white"><i class="bi bi-info-circle"></i> Información del Viaje</div>
<div class="card-body">
<table class="table table-sm mb-0">
<tr><th width="40%">Nº Transporte</th><td class="fw-bold fs-5"><?=e($viaje['nro_transporte'])?></td></tr>
<tr><th>Cliente</th><td><?=e($viaje['cliente_nombre']??'—')?></td></tr>
<tr><th>Tipo de Carga</th><td><span class="badge bg-info text-dark"><?=e($viaje['tipo_carga']??'—')?></span></td></tr>
<tr><th>Fecha Programada</th><td><?=$viaje['fecha_programada']?date('d-m-Y',strtotime($viaje['fecha_programada'])):'—'?></td></tr>
<tr><th>Estado</th><td><?=getEstadoBadge($viaje['estado'])?></td></tr>
<tr><th>Origen</th><td><?=$viaje['origen_manual']?'<span class="badge bg-secondary">Manual</span>':'<span class="badge bg-info text-dark">Importado</span>'?></td></tr>
</table>
</div>
</div>
</div>

<!-- Recursos asignados -->
<div class="col-lg-6">
<div class="card h-100">
<div class="card-header bg-success text-white"><i class="bi bi-truck"></i> Recursos Asignados</div>
<div class="card-body">
<table class="table table-sm mb-0">
<tr><th width="40%">Tracto</th><td><?=$viaje['tracto_patente']?'<span class="badge bg-dark fs-6">'.$viaje['tracto_patente'].'</span>':'<span class="text-warning fw-bold">Sin asignar</span>'?></td></tr>
<tr><th>Semiremolque</th><td><?=$viaje['semiremolque_patente']?'<span class="badge bg-secondary">'.$viaje['semiremolque_patente'].' ('.$viaje['semiremolque_tipo'].')</span>':'<span class="text-warning fw-bold">Sin asignar</span>'?></td></tr>
<tr><th>Conductor</th><td><?=e($viaje['conductor_nombre']??'<span class="text-warning fw-bold">Sin asignar</span>')?></td></tr>
<tr><th>Personal Tráfico</th><td><?=e($viaje['personal_trafico_nombre']??'—')?></td></tr>
</table>
</div>
</div>
</div>

<!-- Timeline de paradas -->
<div class="col-12">
<div class="card">
<div class="card-header bg-secondary text-white"><i class="bi bi-map"></i> Itinerario de Paradas</div>
<div class="card-body">
<div class="timeline">
<?php foreach($paradas as $p):
    $isDestino = $p['tipo'] === 'destino';
    $totalPallets = ($p['pallet_cg']+$p['pallet_fr']);
?>
<div class="timeline-item <?=$isDestino?'destino':($p['completado']?'completado':'')?>">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <span class="badge bg-<?=$isDestino?'success':'warning text-dark'?> me-2">
                <?=$isDestino?'DESTINO':'Parada '.$p['orden']?>
            </span>
            <strong class="fs-6"><?=e($p['planta_nombre']??$p['planta_nombre'])?></strong>
        </div>
        <div class="text-end">
            <?php if($totalPallets > 0): ?>
            <small class="text-muted">
                CG: <strong><?=formatPallet($p['pallet_cg'])?></strong>
                FR: <strong><?=formatPallet($p['pallet_fr'])?></strong>
            </small>
            <?php endif; ?>
        </div>
    </div>
    <div class="text-muted small mt-1">
        <i class="bi bi-clock"></i> Citación: <strong><?=$p['fh_citacion']?date('d-m-Y H:i',strtotime($p['fh_citacion'])):'—'?></strong>
        &nbsp;|&nbsp;
        <?=$isDestino?'Llegada':'Hora real'?>: <strong class="text-<?=$isDestino?'success':'primary'?>"><?=$p['fh_real']?date('d-m-Y H:i',strtotime($p['fh_real'])):'—'?></strong>
        <?php if($p['observaciones']): ?><br><i class="bi bi-chat-text"></i> <?=e($p['observaciones'])?><?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>
</div>
</div>
</div>

<!-- Tarjeta de emergencia -->
<div class="col-lg-6">
<div class="card">
<div class="card-header <?=$tarjeta&&$tarjeta['entregada']&&!$tarjeta['devuelta']?'bg-warning':'bg-light'?>">
    <i class="bi bi-credit-card-2-front"></i> Tarjeta de Emergencia (Combustible)
</div>
<div class="card-body">
<?php if($tarjeta): ?>
<table class="table table-sm mb-0">
<tr><th>Nº Tarjeta</th><td><?=e($tarjeta['numero_tarjeta']??'—')?></td></tr>
<tr><th>Personal Tráfico</th><td><?=e($tarjeta['personal_nombre']??'—')?></td></tr>
<tr><th>Entregada</th><td><?=$tarjeta['entregada']?'<span class="badge bg-success">Sí</span>':'<span class="badge bg-secondary">No</span>'?></td></tr>
<tr><th>Fecha Entrega</th><td><?=$tarjeta['fecha_entrega']?date('d-m-Y H:i',strtotime($tarjeta['fecha_entrega'])):'—'?></td></tr>
<tr><th>Devuelta</th><td><?=$tarjeta['devuelta']?'<span class="badge bg-success">Sí</span>':'<span class="badge bg-warning text-dark">Pendiente</span>'?></td></tr>
<tr><th>Monto Autori.</th><td><?=$tarjeta['monto_autorizado']?formatMoneda($tarjeta['monto_autorizado']):'—'?></td></tr>
</table>
<?php else: ?>
<p class="text-muted mb-2">No hay tarjeta registrada para este viaje.</p>
<?php endif; ?>
<?php if(in_array($_SESSION['rol'],['admin','trafico','operador'])): ?>
<a href="../tarjetas/gestionar.php?viaje_id=<?=$id?>" class="btn btn-sm btn-warning mt-2">
    <i class="bi bi-credit-card-2-front"></i> <?=$tarjeta?'Gestionar':'Registrar'?> Tarjeta
</a>
<?php endif; ?>
</div>
</div>
</div>

<!-- Observaciones -->
<?php if($viaje['observaciones']): ?>
<div class="col-lg-6">
<div class="card">
<div class="card-header bg-light"><i class="bi bi-chat-text"></i> Observaciones</div>
<div class="card-body"><p class="mb-0"><?=nl2br(e($viaje['observaciones']))?></p></div>
</div>
</div>
<?php endif; ?>

<!-- Cambio de estado rápido -->
<?php if(in_array($_SESSION['rol'],['admin','trafico','operador'])): ?>
<div class="col-12 no-print">
<div class="card">
<div class="card-header bg-light"><i class="bi bi-arrow-repeat"></i> Cambiar Estado</div>
<div class="card-body d-flex gap-2 flex-wrap">
<?php foreach(getEstadosViaje() as $est): ?>
<?php if($est !== $viaje['estado']): ?>
<form method="post" action="cambiar_estado.php">
    <input type="hidden" name="id" value="<?=$id?>">
    <input type="hidden" name="estado" value="<?=$est?>">
    <input type="hidden" name="redirect" value="ver.php?id=<?=$id?>">
    <button type="submit" class="btn btn-sm btn-outline-secondary">
        → <?=getEstadoLabel($est)?>
    </button>
</form>
<?php endif; ?>
<?php endforeach; ?>
</div>
</div>
</div>
<?php endif; ?>

</div><!-- /row -->
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
