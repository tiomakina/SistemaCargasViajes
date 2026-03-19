<?php
/**
 * Funciones helper globales del Sistema de Cargas
 */

// ─── Formato ─────────────────────────────────────────────────────────────────

function formatFecha(?string $dt, bool $withTime = false): string {
    if (!$dt || $dt === '0000-00-00 00:00:00') return '—';
    $f = $withTime ? 'd-m-Y H:i' : 'd-m-Y';
    return date($f, strtotime($dt));
}

function formatFechaHora(?string $dt): string {
    return formatFecha($dt, true);
}

function formatPallet(?float $v): string {
    if ($v === null) return '—';
    return number_format($v, 1, ',', '.');
}

function formatMoneda(?float $v): string {
    if ($v === null) return '—';
    return '$' . number_format($v, 0, ',', '.');
}

// ─── Estado de viaje ─────────────────────────────────────────────────────────

function getEstadoBadge(string $estado): string {
    $map = [
        'programado'  => 'secondary',
        'asignado'    => 'info',
        'en_carga'    => 'warning',
        'en_transito' => 'primary',
        'entregado'   => 'success',
        'completado'  => 'dark',
        'cancelado'   => 'danger',
    ];
    $color = $map[$estado] ?? 'light';
    $label = ucfirst(str_replace('_', ' ', $estado));
    return "<span class=\"badge bg-{$color}\">{$label}</span>";
}

function getEstadoLabel(string $estado): string {
    $map = [
        'programado'  => 'Programado',
        'asignado'    => 'Asignado',
        'en_carga'    => 'En Carga',
        'en_transito' => 'En Tránsito',
        'entregado'   => 'Entregado',
        'completado'  => 'Completado',
        'cancelado'   => 'Cancelado',
    ];
    return $map[$estado] ?? $estado;
}

function getEstadosViaje(): array {
    return ['programado','asignado','en_carga','en_transito','entregado','completado','cancelado'];
}

// ─── Consultas frecuentes ────────────────────────────────────────────────────

function getConductoresActivos(PDO $pdo): array {
    return $pdo->query('SELECT id, nombre FROM conductores WHERE activo=1 ORDER BY nombre')->fetchAll();
}

function getTractosActivos(PDO $pdo): array {
    return $pdo->query('SELECT id, patente, marca, modelo FROM tractos WHERE activo=1 ORDER BY patente')->fetchAll();
}

function getSemiremolquesActivos(PDO $pdo): array {
    return $pdo->query('SELECT id, patente, tipo FROM semiremolques WHERE activo=1 ORDER BY patente')->fetchAll();
}

function getPersonalTraficActivo(PDO $pdo): array {
    return $pdo->query('SELECT id, nombre FROM personal_trafico WHERE activo=1 ORDER BY nombre')->fetchAll();
}

function getClientesActivos(PDO $pdo): array {
    return $pdo->query('SELECT id, nombre FROM clientes WHERE activo=1 ORDER BY nombre')->fetchAll();
}

function getPlantasActivas(PDO $pdo, string $tipo = ''): array {
    if ($tipo) {
        $stmt = $pdo->prepare("SELECT id, nombre, tipo FROM plantas WHERE activo=1 AND (tipo=? OR tipo='ambos') ORDER BY nombre");
        $stmt->execute([$tipo]);
        return $stmt->fetchAll();
    }
    return $pdo->query('SELECT id, nombre, tipo FROM plantas WHERE activo=1 ORDER BY nombre')->fetchAll();
}

// ─── Datos de un viaje completo ───────────────────────────────────────────────

function getViaje(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("
        SELECT v.*,
               c.nombre  AS cliente_nombre,
               co.nombre AS conductor_nombre,
               t.patente AS tracto_patente,
               s.patente AS semiremolque_patente, s.tipo AS semiremolque_tipo,
               pt.nombre AS personal_trafico_nombre
        FROM viajes v
        LEFT JOIN clientes c           ON c.id  = v.cliente_id
        LEFT JOIN conductores co       ON co.id = v.conductor_id
        LEFT JOIN tractos t            ON t.id  = v.tracto_id
        LEFT JOIN semiremolques s      ON s.id  = v.semiremolque_id
        LEFT JOIN personal_trafico pt  ON pt.id = v.personal_trafico_id
        WHERE v.id = ?
    ");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getViajeParadas(PDO $pdo, int $viaje_id): array {
    $stmt = $pdo->prepare("
        SELECT vp.*, p.nombre AS planta_nombre_maestra
        FROM viaje_paradas vp
        LEFT JOIN plantas p ON p.id = vp.planta_id
        WHERE vp.viaje_id = ?
        ORDER BY vp.orden
    ");
    $stmt->execute([$viaje_id]);
    return $stmt->fetchAll();
}

function getViajeParadaCarga(PDO $pdo, int $viaje_id): array {
    $stmt = $pdo->prepare("SELECT * FROM viaje_paradas WHERE viaje_id=? AND tipo='carga' ORDER BY orden");
    $stmt->execute([$viaje_id]);
    return $stmt->fetchAll();
}

function getViajeDestino(PDO $pdo, int $viaje_id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM viaje_paradas WHERE viaje_id=? AND tipo='destino' LIMIT 1");
    $stmt->execute([$viaje_id]);
    return $stmt->fetch() ?: null;
}

// ─── Tarjeta de emergencia de un viaje ───────────────────────────────────────

function getTarjetaViaje(PDO $pdo, int $viaje_id): ?array {
    $stmt = $pdo->prepare("
        SELECT te.*, pt.nombre AS personal_nombre
        FROM tarjetas_emergencia te
        LEFT JOIN personal_trafico pt ON pt.id = te.personal_trafico_id
        WHERE te.viaje_id = ?
        ORDER BY te.id DESC LIMIT 1
    ");
    $stmt->execute([$viaje_id]);
    return $stmt->fetch() ?: null;
}

// ─── Planta por nombre (o crear si no existe) ─────────────────────────────────

function getOrCreatePlanta(PDO $pdo, string $nombre): int {
    $stmt = $pdo->prepare("SELECT id FROM plantas WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
    $stmt->execute([trim($nombre)]);
    $row = $stmt->fetch();
    if ($row) return (int)$row['id'];

    $pdo->prepare("INSERT INTO plantas (nombre, tipo) VALUES (?, 'ambos')")->execute([trim($nombre)]);
    return (int)$pdo->lastInsertId();
}

// ─── Sanitización ─────────────────────────────────────────────────────────────

function sanitizeDate(?string $d): ?string {
    if (!$d) return null;
    $ts = strtotime($d);
    return $ts ? date('Y-m-d H:i:s', $ts) : null;
}

function restaUnaHora(?string $dt): ?string {
    if (!$dt) return null;
    $ts = strtotime($dt);
    return $ts ? date('Y-m-d H:i:s', $ts - 3600) : null;
}

// ─── Paginación ───────────────────────────────────────────────────────────────

function paginate(int $total, int $porPagina, int $paginaActual): array {
    $totalPag = max(1, (int)ceil($total / $porPagina));
    return [
        'total'        => $total,
        'por_pagina'   => $porPagina,
        'pagina'       => $paginaActual,
        'total_paginas'=> $totalPag,
        'offset'       => ($paginaActual - 1) * $porPagina,
    ];
}
