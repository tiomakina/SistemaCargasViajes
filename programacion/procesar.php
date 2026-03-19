<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/FileParser.php';
checkLogin(); checkRol(['admin','trafico']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('../programacion/subir.php');
}

$archivoId = (int)($_POST['archivo_id'] ?? 0);
if (!$archivoId) redirect('../programacion/subir.php');

// Verificar que el archivo existe en BD
$stmt = $pdo->prepare("SELECT * FROM archivos_programacion WHERE id=?");
$stmt->execute([$archivoId]);
$archivo = $stmt->fetch();
if (!$archivo) redirect('../programacion/subir.php');

$filePath = UPLOADS_PATH . '/' . $archivo['nombre_guardado'];

try {
    $horasResta = (int)getConfig('HORAS_CITACION', '1');
    $parser = new FileParser($horasResta);
    $viajes = $parser->parse($filePath);

    $resultado = $parser->importar($viajes, $pdo, $archivoId, $_SESSION['user_id']);

    // Actualizar registro del archivo
    $pdo->prepare("UPDATE archivos_programacion SET estado='procesado', total_viajes=?, viajes_importados=?, viajes_actualizados=? WHERE id=?")
        ->execute([count($viajes), $resultado['insertados'], $resultado['actualizados'], $archivoId]);

    registrarLog('programacion','importar_archivo',
        "Archivo ID $archivoId: {$resultado['insertados']} nuevos, {$resultado['actualizados']} actualizados");

    $msg = "Importación completada: <strong>{$resultado['insertados']}</strong> viajes nuevos, "
         . "<strong>{$resultado['actualizados']}</strong> actualizados.";
    if ($resultado['errores']) {
        $msg .= "<br>⚠ " . count($resultado['errores']) . " errores: " . implode('; ', array_slice($resultado['errores'], 0, 3));
    }
    $msgType = $resultado['errores'] ? 'warning' : 'success';

} catch (Throwable $e) {
    $pdo->prepare("UPDATE archivos_programacion SET estado='error',mensaje_error=? WHERE id=?")
        ->execute([$e->getMessage(), $archivoId]);
    $msg = 'Error durante importación: ' . e($e->getMessage());
    $msgType = 'danger';
}

// Redirect con mensaje en sesión
$_SESSION['flash'] = ['msg' => $msg, 'type' => $msgType];
redirect('../viajes/index.php');
