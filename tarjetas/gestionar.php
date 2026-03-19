<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico','operador']);

$viajeId = (int)($_GET['viaje_id'] ?? 0);
$viaje   = getViaje($pdo, $viajeId);
if (!$viaje) redirect('../tarjetas/index.php');

$tarjeta = getTarjetaViaje($pdo, $viajeId);
$personal= getPersonalTraficActivo($pdo);
$msg = $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $traficoId  = (int)$_POST['personal_trafico_id'] ?: null;
    $nroTarjeta = trim($_POST['numero_tarjeta'] ?? '');
    $monto      = (float)str_replace(',','.',$_POST['monto_autorizado']??'0') ?: null;
    $obs        = trim($_POST['observaciones'] ?? '');

    if ($action === 'entregar') {
        if ($tarjeta) {
            $pdo->prepare("UPDATE tarjetas_emergencia SET personal_trafico_id=?,numero_tarjeta=?,monto_autorizado=?,entregada=1,fecha_entrega=NOW(),observaciones=? WHERE id=?")
                ->execute([$traficoId,$nroTarjeta,$monto,$obs,$tarjeta['id']]);
        } else {
            $pdo->prepare("INSERT INTO tarjetas_emergencia (viaje_id,personal_trafico_id,numero_tarjeta,monto_autorizado,entregada,fecha_entrega,observaciones) VALUES (?,?,?,?,1,NOW(),?)")
                ->execute([$viajeId,$traficoId,$nroTarjeta,$monto,$obs]);
        }
        $msg='Tarjeta registrada como entregada.'; $msgType='success';
        registrarLog('tarjetas','entregar_tarjeta',"Viaje $viajeId, tarjeta $nroTarjeta");
        $tarjeta = getTarjetaViaje($pdo, $viajeId);

    } elseif ($action === 'devolver' && $tarjeta) {
        $pdo->prepare("UPDATE tarjetas_emergencia SET devuelta=1,fecha_devolucion=NOW(),observaciones=? WHERE id=?")
            ->execute([$obs,$tarjeta['id']]);
        $msg='Tarjeta registrada como devuelta.'; $msgType='success';
        registrarLog('tarjetas','devolver_tarjeta',"Viaje $viajeId");
        $tarjeta = getTarjetaViaje($pdo, $viajeId);
    }
}

pageHead('Gestionar Tarjeta'); mostrarMenu();
?>
<div class="content-wrapper container-fluid" style="max-width:700px">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-credit-card-2-front text-warning"></i> Tarjeta de Emergencia</h4>
    <a href="../viajes/ver.php?id=<?=$viajeId?>" class="btn btn-outline-primary btn-sm">← Ver Viaje</a>
</div>

<!-- Info viaje -->
<div class="card mb-3">
<div class="card-body">
<div class="row text-sm">
    <div class="col-md-4"><strong>Nº Transporte:</strong> <?=e($viaje['nro_transporte'])?></div>
    <div class="col-md-4"><strong>Cliente:</strong> <?=e($viaje['cliente_nombre']??'—')?></div>
    <div class="col-md-4"><strong>Estado:</strong> <?=getEstadoBadge($viaje['estado'])?></div>
</div>
</div>
</div>

<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=e($msg)?></div><?php endif; ?>

<!-- Estado actual -->
<?php if($tarjeta): ?>
<div class="card mb-3 <?=$tarjeta['entregada']&&!$tarjeta['devuelta']?'border-warning':($tarjeta['devuelta']?'border-success':'')?>">
<div class="card-header fw-bold">Estado Actual de Tarjeta</div>
<div class="card-body">
<table class="table table-sm mb-2">
<tr><th>Nº Tarjeta</th><td><?=e($tarjeta['numero_tarjeta']??'—')?></td></tr>
<tr><th>Personal</th><td><?=e($tarjeta['personal_nombre']??'—')?></td></tr>
<tr><th>Entregada</th><td><?=$tarjeta['entregada']?'<span class="badge bg-success">Sí — '.date('d-m-Y H:i',strtotime($tarjeta['fecha_entrega'])).'</span>':'<span class="badge bg-secondary">No</span>'?></td></tr>
<tr><th>Devuelta</th><td><?=$tarjeta['devuelta']?'<span class="badge bg-success">Sí — '.date('d-m-Y H:i',strtotime($tarjeta['fecha_devolucion'])).'</span>':'<span class="badge bg-warning text-dark">Pendiente</span>'?></td></tr>
<tr><th>Monto Autori.</th><td><?=$tarjeta['monto_autorizado']?formatMoneda($tarjeta['monto_autorizado']):'—'?></td></tr>
</table>
</div>
</div>
<?php endif; ?>

<!-- Formulario entregar -->
<?php if(!$tarjeta || !$tarjeta['entregada']): ?>
<div class="card mb-3">
<div class="card-header bg-warning text-dark"><i class="bi bi-box-arrow-up-right"></i> Registrar Entrega de Tarjeta</div>
<div class="card-body">
<form method="post">
<input type="hidden" name="action" value="entregar">
<div class="row g-3">
    <div class="col-md-6"><label class="form-label">Nº de Tarjeta</label>
    <input class="form-control" name="numero_tarjeta" value="<?=e($tarjeta['numero_tarjeta']??'')?>" required></div>
    <div class="col-md-6"><label class="form-label">Personal de Tráfico</label>
    <select class="form-select" name="personal_trafico_id">
        <option value="">— Seleccionar —</option>
        <?php foreach($personal as $p): ?><option value="<?=$p['id']?>" <?=($tarjeta['personal_trafico_id']??'')==$p['id']?'selected':''?>><?=e($p['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Monto Autorizado ($)</label>
    <input type="number" class="form-control" name="monto_autorizado" value="<?=e($tarjeta['monto_autorizado']??'')?>"></div>
    <div class="col-md-6"><label class="form-label">Observaciones</label>
    <input class="form-control" name="observaciones" value="<?=e($tarjeta['observaciones']??'')?>"></div>
</div>
<button type="submit" class="btn btn-warning mt-3"><i class="bi bi-check-circle"></i> Registrar Entrega</button>
</form>
</div>
</div>
<?php endif; ?>

<!-- Formulario devolver -->
<?php if($tarjeta && $tarjeta['entregada'] && !$tarjeta['devuelta']): ?>
<div class="card">
<div class="card-header bg-success text-white"><i class="bi bi-box-arrow-in-left"></i> Registrar Devolución</div>
<div class="card-body">
<form method="post">
<input type="hidden" name="action" value="devolver">
<div class="mb-3"><label class="form-label">Observaciones sobre devolución</label>
<textarea class="form-control" name="observaciones" rows="2"></textarea></div>
<button type="submit" class="btn btn-success"><i class="bi bi-check-circle"></i> Registrar Devolución</button>
</form>
</div>
</div>
<?php endif; ?>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
