<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico','operador']);

$id = (int)($_GET['id'] ?? 0);
$viaje = getViaje($pdo, $id);
if (!$viaje) redirect('index.php');

$paradas = getViajeParadas($pdo, $id);
$msg = $msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'recursos') {
        // Asignar tracto, semiremolque, conductor, personal tráfico
        $conductorId  = (int)$_POST['conductor_id']  ?: null;
        $tractoId     = (int)$_POST['tracto_id']     ?: null;
        $semiId       = (int)$_POST['semiremolque_id'] ?: null;
        $traficoId    = (int)$_POST['personal_trafico_id'] ?: null;
        $newEstado    = $_POST['estado'] ?? $viaje['estado'];

        $pdo->prepare("UPDATE viajes SET conductor_id=?,tracto_id=?,semiremolque_id=?,personal_trafico_id=?,estado=? WHERE id=?")
            ->execute([$conductorId,$tractoId,$semiId,$traficoId,$newEstado,$id]);
        $msg='Recursos actualizados.'; $msgType='success';
        registrarLog('viajes','asignar_recursos',"Viaje $id: tracto=$tractoId, conductor=$conductorId");
        $viaje = getViaje($pdo, $id); // refrescar

    } elseif ($action === 'parada') {
        // Editar una parada específica
        $paradaId   = (int)$_POST['parada_id'];
        $plantaNombre = trim($_POST['planta_nombre'] ?? '');
        $fhCit      = $_POST['fh_citacion'] ?? '';
        $fhReal     = $_POST['fh_real'] ?? '';
        $palletCg   = (float)str_replace(',','.',$_POST['pallet_cg']??'0');
        $palletFr   = (float)str_replace(',','.',$_POST['pallet_fr']??'0');
        $obs        = trim($_POST['observaciones'] ?? '');

        $plantaId = $plantaNombre ? getOrCreatePlanta($pdo, $plantaNombre) : null;

        $pdo->prepare("UPDATE viaje_paradas SET planta_id=?,planta_nombre=?,fh_citacion=?,fh_real=?,pallet_cg=?,pallet_fr=?,observaciones=? WHERE id=? AND viaje_id=?")
            ->execute([$plantaId,$plantaNombre,$fhCit?:null,$fhReal?:null,$palletCg,$palletFr,$obs,$paradaId,$id]);
        $msg='Parada actualizada.'; $msgType='success';
        $paradas = getViajeParadas($pdo, $id);

    } elseif ($action === 'info') {
        // Editar info básica del viaje
        $tipoCarga   = trim($_POST['tipo_carga'] ?? '');
        $fechaProg   = $_POST['fecha_programada'] ?: null;
        $clienteId   = (int)$_POST['cliente_id'] ?: null;
        $obs         = trim($_POST['observaciones'] ?? '');

        $pdo->prepare("UPDATE viajes SET tipo_carga=?,fecha_programada=?,cliente_id=?,observaciones=? WHERE id=?")
            ->execute([$tipoCarga,$fechaProg,$clienteId,$obs,$id]);
        $msg='Información actualizada.'; $msgType='success';
        $viaje = getViaje($pdo, $id);
    }
}

$conductores  = getConductoresActivos($pdo);
$tractos      = getTractosActivos($pdo);
$semiremolques= getSemiremolquesActivos($pdo);
$personal     = getPersonalTraficActivo($pdo);
$clientes     = getClientesActivos($pdo);
$plantas      = getPlantasActivas($pdo);

pageHead('Editar Viaje'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-pencil-square text-warning"></i> Editar Viaje <strong><?=e($viaje['nro_transporte'])?></strong>
        <?=getEstadoBadge($viaje['estado'])?>
    </h4>
    <div class="d-flex gap-2">
        <a href="ver.php?id=<?=$id?>" class="btn btn-outline-primary btn-sm"><i class="bi bi-eye"></i> Ver</a>
        <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
    </div>
</div>

<?php if ($msg): ?>
<div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=e($msg)?></div>
<?php endif; ?>

<div class="row g-3">

<!-- Asignación de recursos -->
<div class="col-lg-7">
<div class="card">
<div class="card-header bg-success text-white"><i class="bi bi-truck"></i> Asignar / Modificar Recursos</div>
<div class="card-body">
<form method="post">
<input type="hidden" name="action" value="recursos">
<div class="row g-3">
    <div class="col-md-6"><label class="form-label">Tracto</label>
    <select class="form-select" name="tracto_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($tractos as $t): ?><option value="<?=$t['id']?>" <?=$viaje['tracto_id']==$t['id']?'selected':''?>><?=e($t['patente'])?> <?=$t['marca']?e(' - '.$t['marca']):''?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Semiremolque</label>
    <select class="form-select" name="semiremolque_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($semiremolques as $s): ?><option value="<?=$s['id']?>" <?=$viaje['semiremolque_id']==$s['id']?'selected':''?>><?=e($s['patente'])?> (<?=$s['tipo']?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Conductor</label>
    <select class="form-select" name="conductor_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($conductores as $c): ?><option value="<?=$c['id']?>" <?=$viaje['conductor_id']==$c['id']?'selected':''?>><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Personal de Tráfico</label>
    <select class="form-select" name="personal_trafico_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($personal as $p): ?><option value="<?=$p['id']?>" <?=$viaje['personal_trafico_id']==$p['id']?'selected':''?>><?=e($p['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Estado</label>
    <select class="form-select" name="estado">
        <?php foreach(getEstadosViaje() as $est): ?><option value="<?=$est?>" <?=$viaje['estado']===$est?'selected':''?>><?=getEstadoLabel($est)?></option><?php endforeach; ?>
    </select></div>
</div>
<button type="submit" class="btn btn-success mt-3"><i class="bi bi-save"></i> Guardar Recursos</button>
</form>
</div>
</div>
</div>

<!-- Info del viaje -->
<div class="col-lg-5">
<div class="card">
<div class="card-header bg-primary text-white"><i class="bi bi-info-circle"></i> Información General</div>
<div class="card-body">
<form method="post">
<input type="hidden" name="action" value="info">
<div class="row g-2">
    <div class="col-12"><label class="form-label">Cliente</label>
    <select class="form-select form-select-sm" name="cliente_id">
        <option value="">— Seleccionar —</option>
        <?php foreach($clientes as $c): ?><option value="<?=$c['id']?>" <?=$viaje['cliente_id']==$c['id']?'selected':''?>><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-7"><label class="form-label">Tipo de Carga</label>
    <input class="form-control form-control-sm" name="tipo_carga" value="<?=e($viaje['tipo_carga']??'')?>"></div>
    <div class="col-md-5"><label class="form-label">Fecha Programada</label>
    <input type="date" class="form-control form-control-sm" name="fecha_programada" value="<?=e($viaje['fecha_programada']??'')?>"></div>
    <div class="col-12"><label class="form-label">Observaciones</label>
    <textarea class="form-control form-control-sm" name="observaciones" rows="3"><?=e($viaje['observaciones']??'')?></textarea></div>
</div>
<button type="submit" class="btn btn-primary btn-sm mt-2"><i class="bi bi-save"></i> Guardar</button>
</form>
</div>
</div>
</div>

<!-- Edición de paradas -->
<div class="col-12">
<div class="card">
<div class="card-header bg-secondary text-white"><i class="bi bi-map"></i> Editar Paradas / Itinerario</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm table-bordered">
<thead class="table-dark"><tr>
    <th>#</th><th>Tipo</th><th>Planta / Lugar</th><th>FH Citación</th><th>Hora Real</th><th>Pallet CG</th><th>Pallet FR</th><th></th>
</tr></thead>
<tbody>
<?php foreach($paradas as $p): ?>
<tr>
    <td><?=$p['orden']?></td>
    <td><?=$p['tipo']==='destino'?'<span class="badge bg-success">Destino</span>':'<span class="badge bg-warning text-dark">Carga</span>'?></td>
    <td><?=e($p['planta_nombre']??'')?></td>
    <td class="small"><?=$p['fh_citacion']?date('d-m-Y H:i',strtotime($p['fh_citacion'])):'—'?></td>
    <td class="small"><?=$p['fh_real']?date('d-m-Y H:i',strtotime($p['fh_real'])):'—'?></td>
    <td class="text-end"><?=formatPallet($p['pallet_cg'])?></td>
    <td class="text-end"><?=formatPallet($p['pallet_fr'])?></td>
    <td>
        <button type="button" class="btn btn-xs btn-outline-primary btn-sm py-0 px-1"
            data-bs-toggle="modal" data-bs-target="#modalParada"
            data-id="<?=$p['id']?>"
            data-planta="<?=e($p['planta_nombre']??'')?>"
            data-fhcit="<?=$p['fh_citacion']?date('Y-m-d\TH:i',strtotime($p['fh_citacion'])):''?>"
            data-fhreal="<?=$p['fh_real']?date('Y-m-d\TH:i',strtotime($p['fh_real'])):''?>"
            data-palletcg="<?=e($p['pallet_cg']?:'')?>"
            data-palletfr="<?=e($p['pallet_fr']?:'')?>"
            data-obs="<?=e($p['observaciones']??'')?>">
            <i class="bi bi-pencil"></i>
        </button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>

</div><!-- /row -->

<!-- Modal editar parada -->
<div class="modal fade" id="modalParada" tabindex="-1">
<div class="modal-dialog"><form method="post" class="modal-content">
<input type="hidden" name="action" value="parada">
<input type="hidden" name="parada_id" id="mParadaId">
<div class="modal-header bg-secondary text-white"><h5 class="modal-title">Editar Parada</h5>
<button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
<div class="modal-body row g-3">
    <div class="col-12"><label class="form-label">Planta / Lugar</label>
    <input class="form-control" name="planta_nombre" id="mPlanta" list="plantaList">
    <datalist id="plantaList">
        <?php foreach($plantas as $p): ?><option value="<?=e($p['nombre'])?>"><?php endforeach; ?>
    </datalist></div>
    <div class="col-md-6"><label class="form-label">FH Citación</label>
    <input type="datetime-local" class="form-control" name="fh_citacion" id="mFhCit"></div>
    <div class="col-md-6"><label class="form-label">Hora Real (FH - 1h)</label>
    <input type="datetime-local" class="form-control" name="fh_real" id="mFhReal"></div>
    <div class="col-md-6"><label class="form-label">Pallet CG</label>
    <input class="form-control" type="number" step="0.1" name="pallet_cg" id="mPalletCg"></div>
    <div class="col-md-6"><label class="form-label">Pallet FR</label>
    <input class="form-control" type="number" step="0.1" name="pallet_fr" id="mPalletFr"></div>
    <div class="col-12"><label class="form-label">Observaciones</label>
    <textarea class="form-control" name="observaciones" id="mObs" rows="2"></textarea></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
<button type="submit" class="btn btn-primary">Guardar Parada</button></div>
</form></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('modalParada').addEventListener('show.bs.modal', function(e) {
    const b = e.relatedTarget;
    document.getElementById('mParadaId').value = b.dataset.id;
    document.getElementById('mPlanta').value   = b.dataset.planta;
    document.getElementById('mFhCit').value    = b.dataset.fhcit;
    document.getElementById('mFhReal').value   = b.dataset.fhreal;
    document.getElementById('mPalletCg').value = b.dataset.palletcg;
    document.getElementById('mPalletFr').value = b.dataset.palletfr;
    document.getElementById('mObs').value      = b.dataset.obs;
});
// Auto-calcular fh_real al cambiar fh_citacion
document.getElementById('mFhCit').addEventListener('change', function() {
    if (this.value) {
        const d = new Date(this.value);
        d.setHours(d.getHours() - 1);
        document.getElementById('mFhReal').value = d.toISOString().slice(0,16);
    }
});
</script>
<?php mostrarFooter(); ?></body></html>
