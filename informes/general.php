<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/footer.php';
require_once __DIR__ . '/../includes/menu.php';
checkLogin(); checkRol(['admin','trafico']);

// Filtros
$desde    = $_GET['fecha_desde'] ?? date('Y-m-01');
$hasta    = $_GET['fecha_hasta'] ?? date('Y-m-d');
$estFilt  = $_GET['estado'] ?? '';
$cliId    = (int)($_GET['cliente_id'] ?? 0);
$condId   = (int)($_GET['conductor_id'] ?? 0);
$export   = $_GET['export'] ?? '';

$where  = ['v.fecha_programada BETWEEN ? AND ?'];
$params = [$desde, $hasta];

if ($estFilt) { $where[] = 'v.estado=?'; $params[] = $estFilt; }
if ($cliId)   { $where[] = 'v.cliente_id=?'; $params[] = $cliId; }
if ($condId)  { $where[] = 'v.conductor_id=?'; $params[] = $condId; }

$whereStr = implode(' AND ', $where);

$viajes = $pdo->prepare("
    SELECT v.*,
           c.nombre AS cliente_nombre,
           co.nombre AS conductor_nombre,
           t.patente AS tracto_patente,
           s.patente AS semiremolque_patente,
           (SELECT vp.planta_nombre FROM viaje_paradas vp WHERE vp.viaje_id=v.id AND vp.tipo='destino' LIMIT 1) AS destino_nombre,
           (SELECT SUM(pallet_cg) FROM viaje_paradas WHERE viaje_id=v.id) AS total_cg,
           (SELECT SUM(pallet_fr) FROM viaje_paradas WHERE viaje_id=v.id) AS total_fr
    FROM viajes v
    LEFT JOIN clientes c     ON c.id  = v.cliente_id
    LEFT JOIN conductores co ON co.id = v.conductor_id
    LEFT JOIN tractos t      ON t.id  = v.tracto_id
    LEFT JOIN semiremolques s ON s.id = v.semiremolque_id
    WHERE $whereStr
    ORDER BY v.fecha_programada DESC, v.nro_transporte
");
$viajes->execute($params);
$viajes = $viajes->fetchAll();

// ── Exportar Excel ────────────────────────────────────────────────────────────
if ($export === 'excel') {
    require_once __DIR__ . '/../vendor/autoload.php';
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet       = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Informe Viajes');

    $headers = ['Nº Transporte','Cliente','Destino','Fecha Prog.','Tipo Carga','Tracto','Semiremolque','Conductor','Estado','Total CG','Total FR'];
    foreach($headers as $i=>$h) {
        $sheet->setCellValueByColumnAndRow($i+1, 1, $h);
        $sheet->getStyleByColumnAndRow($i+1, 1)->getFont()->setBold(true);
    }

    foreach($viajes as $ri=>$v) {
        $row = $ri+2;
        $cols = [
            $v['nro_transporte'], $v['cliente_nombre']??'', $v['destino_nombre']??'',
            $v['fecha_programada']??'', $v['tipo_carga']??'',
            $v['tracto_patente']??'', $v['semiremolque_patente']??'',
            $v['conductor_nombre']??'', getEstadoLabel($v['estado']),
            (float)$v['total_cg'], (float)$v['total_fr']
        ];
        foreach($cols as $ci=>$val) $sheet->setCellValueByColumnAndRow($ci+1, $row, $val);
    }

    foreach(range('A','K') as $col) $sheet->getColumnDimension($col)->setAutoSize(true);

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="informe_viajes_'.date('Ymd').'.xlsx"');
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

$clientes   = getClientesActivos($pdo);
$conductores= getConductoresActivos($pdo);

pageHead('Informe General'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-file-bar-graph text-primary"></i> Informe General de Viajes</h4>
    <a href="?<?=http_build_query(array_merge($_GET,['export'=>'excel']))?>" class="btn btn-success btn-sm">
        <i class="bi bi-file-excel"></i> Exportar Excel
    </a>
</div>

<div class="filter-bar">
<form method="get" class="row g-2">
    <div class="col-md-2"><label class="form-label form-label-sm mb-1">Desde</label>
    <input type="date" class="form-control form-control-sm" name="fecha_desde" value="<?=e($desde)?>"></div>
    <div class="col-md-2"><label class="form-label form-label-sm mb-1">Hasta</label>
    <input type="date" class="form-control form-control-sm" name="fecha_hasta" value="<?=e($hasta)?>"></div>
    <div class="col-md-2"><label class="form-label form-label-sm mb-1">Estado</label>
    <select class="form-select form-select-sm" name="estado">
        <option value="">Todos</option>
        <?php foreach(getEstadosViaje() as $est): ?><option value="<?=$est?>" <?=$estFilt===$est?'selected':''?>><?=getEstadoLabel($est)?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><label class="form-label form-label-sm mb-1">Cliente</label>
    <select class="form-select form-select-sm" name="cliente_id">
        <option value="">Todos</option>
        <?php foreach($clientes as $c): ?><option value="<?=$c['id']?>" <?=$cliId==$c['id']?'selected':''?>><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-2"><label class="form-label form-label-sm mb-1">Conductor</label>
    <select class="form-select form-select-sm" name="conductor_id">
        <option value="">Todos</option>
        <?php foreach($conductores as $c): ?><option value="<?=$c['id']?>" <?=$condId==$c['id']?'selected':''?>><?=e($c['nombre'])?></option><?php endforeach; ?>
    </select></div>
    <div class="col-md-2 d-flex align-items-end gap-1">
        <button class="btn btn-sm btn-secondary flex-grow-1"><i class="bi bi-search"></i> Filtrar</button>
        <a href="general.php" class="btn btn-sm btn-outline-secondary">✕</a>
    </div>
</form>
</div>

<!-- Resumen -->
<?php
$totalViajes = count($viajes);
$totalCg     = array_sum(array_column($viajes,'total_cg'));
$totalFr     = array_sum(array_column($viajes,'total_fr'));
?>
<div class="row g-2 mb-3">
    <div class="col-md-3"><div class="card text-center py-2"><strong class="fs-4"><?=$totalViajes?></strong><div class="text-muted small">Total Viajes</div></div></div>
    <div class="col-md-3"><div class="card text-center py-2"><strong class="fs-4"><?=number_format($totalCg,1)?></strong><div class="text-muted small">Total Pallet CG</div></div></div>
    <div class="col-md-3"><div class="card text-center py-2"><strong class="fs-4"><?=number_format($totalFr,1)?></strong><div class="text-muted small">Total Pallet FR</div></div></div>
    <div class="col-md-3"><div class="card text-center py-2"><strong class="fs-4"><?=number_format($totalCg+$totalFr,1)?></strong><div class="text-muted small">Total Pallets</div></div></div>
</div>

<div class="card"><div class="table-responsive">
<table class="table table-hover table-sm mb-0" style="font-size:.82rem">
<thead class="table-dark"><tr>
    <th>Nº Transporte</th><th>Cliente</th><th>Destino</th><th>Fecha</th><th>Tipo</th>
    <th>Tracto</th><th>Semiremolque</th><th>Conductor</th><th>Estado</th><th>CG</th><th>FR</th><th></th>
</tr></thead>
<tbody>
<?php foreach($viajes as $v): ?>
<tr>
    <td class="fw-bold"><?=e($v['nro_transporte'])?></td>
    <td><?=e($v['cliente_nombre']??'—')?></td>
    <td><?=e($v['destino_nombre']??'—')?></td>
    <td><?=$v['fecha_programada']?date('d-m-Y',strtotime($v['fecha_programada'])):'—'?></td>
    <td><span class="badge bg-info text-dark"><?=e($v['tipo_carga']??'—')?></span></td>
    <td><?=$v['tracto_patente']?'<span class="badge bg-dark">'.$v['tracto_patente'].'</span>':'—'?></td>
    <td><?=$v['semiremolque_patente']??'—'?></td>
    <td class="small"><?=e($v['conductor_nombre']??'—')?></td>
    <td><?=getEstadoBadge($v['estado'])?></td>
    <td class="text-end"><?=formatPallet($v['total_cg'])?></td>
    <td class="text-end"><?=formatPallet($v['total_fr'])?></td>
    <td><a href="../viajes/ver.php?id=<?=$v['id']?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; ?>
<?php if(!$viajes): ?><tr><td colspan="12" class="text-center py-3 text-muted">Sin resultados para los filtros seleccionados.</td></tr><?php endif; ?>
</tbody>
</table>
</div></div>

</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<?php mostrarFooter(); ?></body></html>
