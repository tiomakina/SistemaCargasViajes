<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
checkLogin(); checkRol(['admin','trafico','operador']);

$id      = (int)($_POST['id'] ?? 0);
$estado  = $_POST['estado'] ?? '';
$redirect= $_POST['redirect'] ?? 'index.php';
$validos = getEstadosViaje();

if ($id && in_array($estado, $validos)) {
    $pdo->prepare("UPDATE viajes SET estado=? WHERE id=?")->execute([$estado, $id]);
    registrarLog('viajes','cambiar_estado',"Viaje $id → $estado");
}

header('Location: ' . $redirect);
exit();
