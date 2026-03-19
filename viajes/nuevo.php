<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico']);

$msg = $msgType = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nroTransporte = trim($_POST['nro_transporte'] ?? '');
    $clienteId     = (int)$_POST['cliente_id'] ?: null;
    $tipoCarga     = trim($_POST['tipo_carga'] ?? '');
    $fechaProg     = $_POST['fecha_programada'] ?: null;
    $conductorId   = (int)$_POST['conductor_id'] ?: null;
    $tractoId      = (int)$_POST['tracto_id'] ?: null;
    $semiId        = (int)$_POST['semiremolque_id'] ?: null;
    $traficoId     = (int)$_POST['personal_trafico_id'] ?: null;
    $obs           = trim($_POST['observaciones'] ?? '');

    if (!$nroTransporte) {
        $msg = 'El Nº de Transporte es obligatorio.'; $msgType = 'danger';
    } else {
        // Verificar duplicado
        $dup = $pdo->prepare("SELECT id FROM viajes WHERE nro_transporte=?");
        $dup->execute([$nroTransporte]);
        if ($dup->fetchColumn()) {
            $msg = "Ya existe un viaje con Nº Transporte <strong>$nroTransporte</strong>."; $msgType = 'warning';
        } else {
            $pdo->prepare("INSERT INTO viajes (nro_transporte,cliente_id,tipo_carga,fecha_programada,conductor_id,tracto_id,semiremolque_id,personal_trafico_id,observaciones,origen_manual,created_by)
                           VALUES (?,?,?,?,?,?,?,?,?,1,?)")
                ->execute([$nroTransporte,$clienteId,$tipoCarga,$fechaProg,$conductorId,$tractoId,$semiId,$traficoId,$obs,$_SESSION['user_id']]);
            $viajeId = (int)$pdo->lastInsertId();

            // Procesar paradas dinámicas
            $paradas = $_POST['paradas'] ?? [];
            foreach ($paradas as $idx => $p) {
                $pNombre = trim($p['planta_nombre'] ?? '');
                if (!$pNombre) continue;
                $pTipo   = ($idx == count($paradas)-1) ? 'destino' : 'carga';
                $fhCit   = $p['fh_citacion'] ?: null;
                $fhReal  = $fhCit ? date('Y-m-d H:i:s', strtotime($fhCit) - 3600) : null;
                $plantaId= getOrCreatePlanta($pdo, $pNombre);
                $pdo->prepare("INSERT INTO viaje_paradas (viaje_id,orden,planta_id,planta_nombre,tipo,fh_citacion,fh_real,pallet_cg,pallet_fr,observaciones)
                               VALUES (?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$viajeId,$idx+1,$plantaId,$pNombre,$pTipo,$fhCit,$fhReal,
                               (float)str_replace(',','.',$p['pallet_cg']??'0'),
                               (float)str_replace(',','.',$p['pallet_fr']??'0'),
                               trim($p['observaciones']??'')]);
            }

            registrarLog('viajes','crear_viaje_manual',"Nro: $nroTransporte");
            redirect('ver.php?id='.$viajeId);
        }
    }
}

$conductores  = getConductoresActivos($pdo);
$tractos      = getTractosActivos($pdo);
$semiremolques= getSemiremolquesActivos($pdo);
$personal     = getPersonalTraficActivo($pdo);
$clientes     = getClientesActivos($pdo);
$plantas      = getPlantasActivas($pdo);

pageHead('Nuevo Viaje Manual'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-plus-circle text-primary"></i> Nuevo Viaje Manual</h4>
    <a href="index.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Volver</a>
</div>
<?php if ($msg): ?><div class="alert alert-<?=$msgType?> alert-dismissible"><button class="btn-close" data-bs-dismiss="alert"></button><?=$msg?></div><?php endif; ?>

<form method="post">
<div class="row g-3">
<div class="col-lg-6">
<div class="card">
<div class="card-header bg-primary text-white"><i class="bi bi-info-circle"></i> Información del Viaje</div>
<div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label fw-semibold">Nº Transporte *</label>
    <input class="form-control" name="nro_transporte" required placeholder="Ej: 6658426"></div>
    <div class="col-md-6"><label class="form-label">Tipo de Carga</label>
    <input class="form-control" name="tipo_carga" placeholder="Ej: 26 P / Mixto"></div>
    <div class="col-md-6"><label class="form-label">Cliente</label>
    <select class="form-select" name="cliente_id">
        <option value="">— Seleccionar —</option>
        <?php foreach($clientes as $c): ?><option value="<?=$c['id']?>"><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Fecha Programada</label>
    <input type="date" class="form-control" name="fecha_programada"></div>
    <div class="col-12"><label class="form-label">Observaciones</label>
    <textarea class="form-control" name="observaciones" rows="2"></textarea></div>
</div>
</div>
</div>

<div class="col-lg-6">
<div class="card">
<div class="card-header bg-success text-white"><i class="bi bi-truck"></i> Recursos</div>
<div class="card-body row g-3">
    <div class="col-md-6"><label class="form-label">Tracto</label>
    <select class="form-select" name="tracto_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($tractos as $t): ?><option value="<?=$t['id']?>"><?=e($t['patente'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Semiremolque</label>
    <select class="form-select" name="semiremolque_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($semiremolques as $s): ?><option value="<?=$s['id']?>"><?=e($s['patente'])?> (<?=$s['tipo']?>)</option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Conductor</label>
    <select class="form-select" name="conductor_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($conductores as $c): ?><option value="<?=$c['id']?>"><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-6"><label class="form-label">Personal de Tráfico</label>
    <select class="form-select" name="personal_trafico_id">
        <option value="">— Sin asignar —</option>
        <?php foreach($personal as $p): ?><option value="<?=$p['id']?>"><?=e($p['nombre'])?></option><?php endforeach; ?>
    </select></div>
</div>
</div>
</div>

<!-- Paradas dinámicas -->
<div class="col-12">
<div class="card">
<div class="card-header bg-secondary text-white d-flex justify-content-between">
    <span><i class="bi bi-map"></i> Paradas / Itinerario</span>
    <small class="align-self-center">La última parada se considerará el Destino</small>
</div>
<div class="card-body">
<div id="paradasContainer">
<div class="parada-row row g-2 mb-2 align-items-end p-2 bg-light rounded">
    <div class="col-md-3"><label class="form-label form-label-sm">Planta / Lugar</label>
    <input class="form-control form-control-sm" name="paradas[0][planta_nombre]" list="plantaList" placeholder="Ej: Planta Lo Miranda"></div>
    <div class="col-md-2"><label class="form-label form-label-sm">FH Citación</label>
    <input type="datetime-local" class="form-control form-control-sm fh-citacion" name="paradas[0][fh_citacion]"></div>
    <div class="col-md-2"><label class="form-label form-label-sm">Pallet CG</label>
    <input type="number" step="0.1" class="form-control form-control-sm" name="paradas[0][pallet_cg]" value="0"></div>
    <div class="col-md-2"><label class="form-label form-label-sm">Pallet FR</label>
    <input type="number" step="0.1" class="form-control form-control-sm" name="paradas[0][pallet_fr]" value="0"></div>
    <div class="col-md-2"><label class="form-label form-label-sm">Obs</label>
    <input class="form-control form-control-sm" name="paradas[0][observaciones]"></div>
    <div class="col-md-1 pt-2"><button type="button" class="btn btn-danger btn-sm remove-parada"><i class="bi bi-trash"></i></button></div>
</div>
</div>
<button type="button" id="addParada" class="btn btn-outline-secondary btn-sm mt-2">
    <i class="bi bi-plus-circle"></i> Agregar Parada
</button>
<datalist id="plantaList">
    <?php foreach($plantas as $p): ?><option value="<?=e($p['nombre'])?>"><?php endforeach; ?>
</datalist>
</div>
</div>
</div>

<div class="col-12">
<button type="submit" class="btn btn-primary btn-lg"><i class="bi bi-save"></i> Crear Viaje</button>
<a href="index.php" class="btn btn-secondary btn-lg ms-2">Cancelar</a>
</div>

</div><!-- /row -->
</form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let paradaIdx = 1;
document.getElementById('addParada').addEventListener('click', function() {
    const tpl = document.querySelector('.parada-row').cloneNode(true);
    tpl.querySelectorAll('input').forEach(inp => {
        inp.name = inp.name.replace('[0]', '[' + paradaIdx + ']');
        inp.value = inp.type === 'number' ? '0' : '';
    });
    document.getElementById('paradasContainer').appendChild(tpl);
    paradaIdx++;
});
document.getElementById('paradasContainer').addEventListener('click', function(e) {
    if (e.target.closest('.remove-parada')) {
        const rows = document.querySelectorAll('.parada-row');
        if (rows.length > 1) e.target.closest('.parada-row').remove();
    }
});
</script>
<?php mostrarFooter(); ?></body></html>
