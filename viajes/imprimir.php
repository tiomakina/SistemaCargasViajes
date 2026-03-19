<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
checkLogin();

$id    = (int)($_GET['id'] ?? 0);
$viaje = getViaje($pdo, $id);
if (!$viaje) die('Viaje no encontrado.');

$paradas = getViajeParadas($pdo, $id);
$tarjeta = getTarjetaViaje($pdo, $id);

$totalCg = array_sum(array_column($paradas, 'pallet_cg'));
$totalFr = array_sum(array_column($paradas, 'pallet_fr'));
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Hoja de Viaje <?=e($viaje['nro_transporte'])?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-size: 11pt; font-family: Arial, sans-serif; }
.no-print { display: block; }
@media print {
    .no-print { display: none !important; }
    @page { margin: 1.5cm; }
    body { font-size: 10pt; }
    .card { border: 1px solid #999 !important; }
}
.header-empresa { border: 2px solid #1a3a5c; border-radius: 8px; padding: 10px 20px; }
table th, table td { padding: 4px 8px !important; font-size: 10pt; }
.firma-box { border-top: 1px solid #333; width: 180px; margin-top: 40px; text-align: center; font-size: 9pt; }
</style>
</head>
<body>
<div class="container" style="max-width:820px">

<div class="no-print text-end mb-2">
    <button onclick="window.print()" class="btn btn-primary btn-sm"><i>🖨</i> Imprimir</button>
    <a href="ver.php?id=<?=$id?>" class="btn btn-outline-secondary btn-sm">← Volver</a>
</div>

<!-- Encabezado -->
<div class="header-empresa d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0 fw-bold" style="color:#1a3a5c">TRANSPORTES LASAMA LTDA.</h5>
        <small class="text-muted">Sistema de Programación de Cargas</small>
    </div>
    <div class="text-end">
        <h4 class="mb-0">HOJA DE VIAJE</h4>
        <div class="fw-bold fs-5" style="color:#1a3a5c"><?=e($viaje['nro_transporte'])?></div>
    </div>
</div>

<!-- Datos del viaje -->
<div class="row g-2 mb-3">
<div class="col-6">
<table class="table table-bordered table-sm">
<tr><th width="45%" class="bg-light">Nº Transporte</th><td class="fw-bold"><?=e($viaje['nro_transporte'])?></td></tr>
<tr><th class="bg-light">Cliente</th><td><?=e($viaje['cliente_nombre']??'—')?></td></tr>
<tr><th class="bg-light">Tipo de Carga</th><td><?=e($viaje['tipo_carga']??'—')?></td></tr>
<tr><th class="bg-light">Fecha Programada</th><td><?=$viaje['fecha_programada']?date('d-m-Y',strtotime($viaje['fecha_programada'])):'—'?></td></tr>
<tr><th class="bg-light">Estado</th><td><?=strtoupper(str_replace('_',' ',$viaje['estado']))?></td></tr>
</table>
</div>
<div class="col-6">
<table class="table table-bordered table-sm">
<tr><th width="45%" class="bg-light">Tracto</th><td class="fw-bold"><?=e($viaje['tracto_patente']??'______________')?></td></tr>
<tr><th class="bg-light">Semiremolque</th><td class="fw-bold"><?=e($viaje['semiremolque_patente']??'______________')?></td></tr>
<tr><th class="bg-light">Conductor</th><td><?=e($viaje['conductor_nombre']??'__________________________')?></td></tr>
<tr><th class="bg-light">Tráfico</th><td><?=e($viaje['personal_trafico_nombre']??'—')?></td></tr>
<tr><th class="bg-light">Tarjeta Emerg.</th><td><?=$tarjeta&&$tarjeta['entregada']?e($tarjeta['numero_tarjeta']??'—'):'No entregada'?></td></tr>
</table>
</div>
</div>

<!-- Itinerario -->
<h6 class="fw-bold border-bottom pb-1">ITINERARIO DE CARGAS Y DESTINO</h6>
<table class="table table-bordered table-sm mb-3">
<thead class="table-dark">
<tr><th>#</th><th>Tipo</th><th>Planta / Destino</th><th>FH Citación</th><th>Hora Real</th><th>Pallet CG</th><th>Pallet FR</th><th>Observaciones</th></tr>
</thead>
<tbody>
<?php foreach($paradas as $p): ?>
<tr <?=$p['tipo']==='destino'?'style="background:#d1e7dd"':''?>>
    <td><?=$p['orden']?></td>
    <td><?=strtoupper($p['tipo'])?></td>
    <td class="fw-bold"><?=e($p['planta_nombre']??'')?></td>
    <td><?=$p['fh_citacion']?date('d-m-Y H:i',strtotime($p['fh_citacion'])):'—'?></td>
    <td><?=$p['fh_real']?date('d-m-Y H:i',strtotime($p['fh_real'])):'—'?></td>
    <td class="text-end"><?=formatPallet($p['pallet_cg'])?></td>
    <td class="text-end"><?=formatPallet($p['pallet_fr'])?></td>
    <td><?=e($p['observaciones']??'')?></td>
</tr>
<?php endforeach; ?>
<tr class="table-warning fw-bold">
    <td colspan="5" class="text-end">TOTALES:</td>
    <td class="text-end"><?=formatPallet($totalCg)?></td>
    <td class="text-end"><?=formatPallet($totalFr)?></td>
    <td></td>
</tr>
</tbody>
</table>

<?php if($viaje['observaciones']): ?>
<div class="mb-3"><strong>Observaciones:</strong> <?=nl2br(e($viaje['observaciones']))?></div>
<?php endif; ?>

<!-- Firmas -->
<div class="row mt-4 no-print-margin">
    <div class="col-4 text-center"><div class="firma-box mx-auto">Conductor</div></div>
    <div class="col-4 text-center"><div class="firma-box mx-auto">Personal de Tráfico</div></div>
    <div class="col-4 text-center"><div class="firma-box mx-auto">Recepción en Destino</div></div>
</div>

<div class="text-muted small text-end mt-3">
    Impreso: <?=date('d-m-Y H:i')?> — <?=APP_NAME?> v<?=APP_VERSION?>
</div>

</div>
</body>
</html>
