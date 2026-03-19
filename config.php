<?php
/**
 * Configuración principal - Sistema de Programación de Cargas
 * TRANSPORTES LASAMA LTDA.
 */

// Cargar Composer autoload
$vendorPath = __DIR__ . '/vendor/autoload.php';
if (!file_exists($vendorPath)) {
    die('<h3>Error: Ejecute "composer install" en el directorio del sistema.</h3>');
}
require_once $vendorPath;

// Cargar variables de entorno desde .env
$dotenvFile = __DIR__ . '/.env';
if (file_exists($dotenvFile)) {
    $dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
    $dotenv->load();
}

// Constantes de la aplicación
define('APP_ENV',  $_ENV['APP_ENV']  ?? 'production');
define('APP_NAME', $_ENV['APP_NAME'] ?? 'Programa de Cargas - LASAMA');
define('APP_URL',  $_ENV['APP_URL']  ?? '/');
define('APP_VERSION', '1.0.0');
define('IS_TEST', APP_ENV === 'test');

// Zona horaria
date_default_timezone_set($_ENV['TIMEZONE'] ?? 'America/Santiago');

// Constantes de base de datos
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'lasama_cargas');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

// Directorios
define('ROOT_PATH',    __DIR__);
define('UPLOADS_PATH', __DIR__ . '/uploads');
define('BACKUP_PATH',  __DIR__ . '/backup/dumps');

// Conexión PDO
try {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    if (IS_TEST || (APP_ENV === 'production' && isset($_GET['debug']))) {
        die('<h3>Error de conexión: ' . htmlspecialchars($e->getMessage()) . '</h3>');
    }
    die('<h3>Error de conexión a la base de datos. Contacte al administrador.</h3>');
}

// ─── Funciones de autenticación ──────────────────────────────────────────────

function checkLogin() {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . APP_URL . 'login.php');
        exit();
    }
}

function checkRol(array $roles) {
    if (!in_array($_SESSION['rol'] ?? '', $roles)) {
        http_response_code(403);
        die('<div class="alert alert-danger m-4">No tiene permisos para acceder a esta sección.</div>');
    }
}

function isAdmin(): bool {
    return ($_SESSION['rol'] ?? '') === 'admin';
}

// ─── Funciones de log ────────────────────────────────────────────────────────

function registrarLog(string $modulo, string $accion, string $detalle = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO logs (usuario_id, modulo, accion, detalle, ip) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $modulo, $accion, $detalle,
            $_SERVER['REMOTE_ADDR'] ?? ''
        ]);
    } catch (Throwable $e) {
        // No interrumpir la app por falla de log
    }
}

// ─── Funciones de configuración ──────────────────────────────────────────────

function getConfig(string $clave, string $default = ''): string {
    global $pdo;
    static $cache = [];
    if (isset($cache[$clave])) return $cache[$clave];
    try {
        $stmt = $pdo->prepare('SELECT valor FROM configuraciones WHERE clave = ?');
        $stmt->execute([$clave]);
        $val = $stmt->fetchColumn();
        $cache[$clave] = $val !== false ? $val : $default;
    } catch (Throwable $e) {
        $cache[$clave] = $default;
    }
    return $cache[$clave];
}

function setConfig(string $clave, string $valor, string $desc = '') {
    global $pdo;
    $pdo->prepare('INSERT INTO configuraciones (clave, valor, descripcion) VALUES (?,?,?)
        ON DUPLICATE KEY UPDATE valor=VALUES(valor)')
        ->execute([$clave, $valor, $desc]);
}

// ─── Helpers generales ───────────────────────────────────────────────────────

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url) {
    header('Location: ' . $url);
    exit();
}

function jsonResponse(array $data, int $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit();
}
