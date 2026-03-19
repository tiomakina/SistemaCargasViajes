<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/footer.php';
require_once __DIR__ . '/includes/menu.php';
checkLogin();

// ── KPIs ──────────────────────────────────────────────────────────────────────
$hoy    = date('Y-m-d');
$kpis   = [];

$kpis['hoy']        = $pdo->prepare("SELECT COUNT(*) FROM viajes WHERE fecha_programada=?")->execute([$hoy]) ? (int)$pdo->query("SELECT COUNT(*) FROM viajes WHERE fecha_programada='$hoy'")->fetchColumn() : 0;
$kpis['programado'] = (int)$pdo->query("SELECT COUNT(*) FROM viajes WHERE estado='programado'")->fetchColumn();
$kpis['en_transito']= (int)$pdo->query("SELECT COUNT(*) FROM viajes WHERE estado='en_transito'")->fetchColumn();
$kpis['completado'] = (int)$pdo->query("SELECT COUNT(*) FROM viajes WHERE estado='completado' AND DATE(updated_at)=CURDATE()")->fetchColumn();
$kpis['sin_tracto'] = (int)$pdo->query("SELECT COUNT(*) FROM viajes WHERE tracto_id IS NULL AND estado NOT IN ('completado','cancelado')")->fetchColumn();
$kpis['tarjetas_pend'] = (int)$pdo->query("SELECT COUNT(*) FROM tarjetas_emergencia WHERE entregada=1 AND devuelta=0")->fetchColumn();

// ── Últimos viajes ─────────────────────────────────────────────────────────────
$ultimosViajes = $pdo->query("
    SELECT v.id, v.nro_transporte, v.estado, v.fecha_programada, v.tipo_carga,
           c.nombre AS cliente_nombre,
           co.nombre AS conductor_nombre,
           t.patente AS tracto_patente,
           (SELECT vp.planta_nombre FROM viaje_paradas vp WHERE vp.viaje_id=v.id AND vp.tipo='destino' LIMIT 1) AS destino
    FROM viajes v
    LEFT JOIN clientes c     ON c.id  = v.cliente_id
    LEFT JOIN conductores co ON co.id = v.conductor_id
    LEFT JOIN tractos t      ON t.id  = v.tracto_id
    WHERE v.fecha_programada >= CURDATE() - INTERVAL 2 DAY
    ORDER BY v.fecha_programada ASC, v.nro_transporte
    LIMIT 15
")->fetchAll();

// ── Próximas citaciones (próximas 24h) ────────────────────────────────────────
$prox24h = $pdo->query("
    SELECT vp.fh_real, vp.planta_nombre, vp.tipo,
           v.nro_transporte, v.id AS viaje_id, v.estado,
           t.patente AS tracto
    FROM viaje_paradas vp
    JOIN viajes v ON v.id = vp.viaje_id
    LEFT JOIN tractos t ON t.id = v.tracto_id
    WHERE vp.fh_real BETWEEN NOW() AND NOW() + INTERVAL 24 HOUR
      AND v.estado NOT IN ('completado','cancelado')
    ORDER BY vp.fh_real
    LIMIT 20
")->fetchAll();

// ── Datos para gráfico (estados) ───────────────────────────────────────────────
$estadosData = $pdo->query("SELECT estado, COUNT(*) as cnt FROM viajes GROUP BY estado")->fetchAll();
$chartLabels = array_column($estadosData, 'estado');
$chartData   = array_column($estadosData, 'cnt');

// ── Viajes por día últimos 7 días ─────────────────────────────────────────────
$porDia = $pdo->query("
    SELECT DATE(fecha_programada) AS dia, COUNT(*) AS cnt
    FROM viajes
    WHERE fecha_programada >= CURDATE() - INTERVAL 7 DAY
    GROUP BY dia ORDER BY dia
")->fetchAll();

pageHead('Dashboard'); mostrarMenu();
?>
<div class="content-wrapper container-fluid">
<div class="d-flex justify-content-between align-items-center mb-3">
    <h4><i class="bi bi-speedometer2 text-primary"></i> Dashboard
        <small class="text-muted fs-6"><?=date('l, d \d\e F \d\e Y')?></small>
    </h4>
    <small class="text-muted">Usuario: <strong><?=e($_SESSION['nombre_completo']??$_SESSION['username'])?></strong></small>
</div>

<!-- KPIs -->
<div class="row g-3 mb-4">
    <div class="col-md-2">
        <div class="card kpi-card kpi-primary h-100">
        <div class="card-body text-center py-3">
            <div class="kpi-number text-primary"><?=$kpis['hoy']?></div>
            <div class="kpi-label text-muted">Viajes Hoy</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card kpi-card kpi-warning h-100">
        <div class="card-body text-center py-3">
            <div class="kpi-number text-warning"><?=$kpis['programado']?></div>
            <div class="kpi-label text-muted">Programados</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card kpi-card kpi-info h-100">
        <div class="card-body text-center py-3">
            <div class="kpi-number text-info"><?=$kpis['en_transito']?></div>
            <div class="kpi-label text-muted">En Tránsito</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card kpi-card kpi-success h-100">
        <div class="card-body text-center py-3">
            <div class="kpi-number text-success"><?=$kpis['completado']?></div>
            <div class="kpi-label text-muted">Completados Hoy</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card kpi-card kpi-danger h-100">
        <div class="card-body text-center py-3">
            <div class="kpi-number text-danger"><?=$kpis['sin_tracto']?></div>
            <div class="kpi-label text-muted">Sin Tracto</div>
        </div></div>
    </div>
    <div class="col-md-2">
        <div class="card kpi-card <?=$kpis['tarjetas_pend']?'kpi-warning':'kpi-success'?> h-100">
        <div class="card-body text-center py-3">
            <div class="kpi-number <?=$kpis['tarjetas_pend']?'text-warning':'text-success'?>"><?=$kpis['tarjetas_pend']?></div>
            <div class="kpi-label text-muted">Tarjetas Pend.</div>
        </div></div>
    </div>
</div>

<div class="row g-3 mb-3">

<!-- Gráfico estados -->
<div class="col-lg-4">
<div class="card h-100">
<div class="card-header bg-primary text-white"><i class="bi bi-pie-chart"></i> Viajes por Estado</div>
<div class="card-body d-flex align-items-center justify-content-center">
    <canvas id="chartEstados" style="max-height:220px"></canvas>
</div>
</div>
</div>

<!-- Gráfico últimos 7 días -->
<div class="col-lg-4">
<div class="card h-100">
<div class="card-header bg-success text-white"><i class="bi bi-bar-chart"></i> Viajes Últimos 7 Días</div>
<div class="card-body">
    <canvas id="chartDias" style="max-height:220px"></canvas>
</div>
</div>
</div>

<!-- Próximas citaciones -->
<div class="col-lg-4">
<div class="card h-100">
<div class="card-header bg-warning text-dark"><i class="bi bi-clock-fill"></i> Próximas Citaciones (24h)</div>
<div class="card-body p-0" style="max-height:280px;overflow-y:auto">
<?php if($prox24h): ?>
<table class="table table-sm mb-0" style="font-size:.78rem">
<tbody>
<?php foreach($prox24h as $p): ?>
<tr>
    <td><?=$p['fh_real']?date('d H:i',strtotime($p['fh_real'])):''?></td>
    <td><a href="viajes/ver.php?id=<?=$p['viaje_id']?>"><?=e($p['nro_transporte'])?></a></td>
    <td><?=e($p['planta_nombre'])?></td>
    <td><?=$p['tracto']?'<span class="badge bg-dark">'.$p['tracto'].'</span>':'<span class="text-warning">⚠</span>'?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<p class="text-muted p-3 mb-0">Sin citaciones en las próximas 24 horas.</p>
<?php endif; ?>
</div>
</div>
</div>

</div><!-- /row gráficos -->

<!-- Listado de viajes activos -->
<div class="card">
<div class="card-header d-flex justify-content-between">
    <span><i class="bi bi-list-ul"></i> Viajes Recientes / Activos</span>
    <a href="viajes/index.php" class="btn btn-sm btn-outline-primary">Ver todos →</a>
</div>
<div class="table-responsive">
<table class="table table-hover table-sm mb-0" style="font-size:.82rem">
<thead class="table-dark">
<tr><th>Nº Transporte</th><th>Cliente</th><th>Destino</th><th>Fecha</th><th>Tracto</th><th>Conductor</th><th>Estado</th><th></th></tr>
</thead>
<tbody>
<?php foreach($ultimosViajes as $v): ?>
<tr>
    <td class="fw-bold"><?=e($v['nro_transporte'])?></td>
    <td><?=e($v['cliente_nombre']??'—')?></td>
    <td><?=e($v['destino']??'—')?></td>
    <td><?=$v['fecha_programada']?date('d-m',strtotime($v['fecha_programada'])):'—'?></td>
    <td><?=$v['tracto_patente']?'<span class="badge bg-dark">'.$v['tracto_patente'].'</span>':'<span class="text-danger">Sin asignar</span>'?></td>
    <td class="small"><?=e($v['conductor_nombre']??'—')?></td>
    <td><?=getEstadoBadge($v['estado'])?></td>
    <td><a href="viajes/ver.php?id=<?=$v['id']?>" class="btn btn-sm btn-outline-primary py-0 px-1"><i class="bi bi-eye"></i></a></td>
</tr>
<?php endforeach; ?>
<?php if(!$ultimosViajes): ?><tr><td colspan="8" class="text-center text-muted py-3">No hay viajes recientes. <a href="programacion/subir.php">Subir archivo de programación</a>.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
</div>

</div><!-- /content-wrapper -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
// Gráfico estados (dona)
const estColors = {
    programado:'#6c757d', asignado:'#0dcaf0', en_carga:'#ffc107',
    en_transito:'#0d6efd', entregado:'#198754', completado:'#212529', cancelado:'#dc3545'
};
const labels = <?=json_encode($chartLabels)?>;
const data   = <?=json_encode($chartData)?>;
new Chart(document.getElementById('chartEstados'), {
    type: 'doughnut',
    data: { labels, datasets:[{ data, backgroundColor: labels.map(l=>estColors[l]||'#aaa'), borderWidth:1 }] },
    options: { plugins:{ legend:{ position:'bottom', labels:{font:{size:11}} } }, responsive:true }
});

// Gráfico días
const dias = <?=json_encode(array_column($porDia,'dia'))?>;
const cnts = <?=json_encode(array_column($porDia,'cnt'))?>;
new Chart(document.getElementById('chartDias'), {
    type: 'bar',
    data: { labels: dias.map(d=>d.slice(5)), datasets:[{ label:'Viajes', data:cnts, backgroundColor:'#0d6efd77', borderColor:'#0d6efd', borderWidth:1 }] },
    options: { scales:{ y:{ beginAtZero:true, ticks:{stepSize:1} } }, plugins:{legend:{display:false}}, responsive:true }
});
</script>
<?php mostrarFooter(); ?></body></html>
