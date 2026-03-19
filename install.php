<?php
/**
 * INSTALADOR - Sistema de Programación de Cargas v1.0
 * TRANSPORTES LASAMA LTDA.
 *
 * Ejecutar UNA SOLA VEZ desde el navegador o CLI para crear la BD y tablas.
 * Eliminar o proteger este archivo después de la instalación.
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

// Parámetros de conexión (se pueden sobreescribir por POST)
$cfg = [
    'db_host' => $_POST['db_host'] ?? 'localhost',
    'db_port' => $_POST['db_port'] ?? '3306',
    'db_name' => $_POST['db_name'] ?? 'lasama_cargas',
    'db_user' => $_POST['db_user'] ?? 'root',
    'db_pass' => $_POST['db_pass'] ?? '',
    'admin_user' => $_POST['admin_user'] ?? 'admin',
    'admin_pass' => $_POST['admin_pass'] ?? 'Admin2025!',
    'admin_nombre' => $_POST['admin_nombre'] ?? 'Administrador',
    'admin_email' => $_POST['admin_email'] ?? 'admin@lasama.cl',
];

$messages = [];
$installed = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['instalar'])) {
    try {
        // Conectar sin seleccionar BD para crearla si no existe
        $dsn0 = "mysql:host={$cfg['db_host']};port={$cfg['db_port']};charset=utf8mb4";
        $pdo  = new PDO($dsn0, $cfg['db_user'], $cfg['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$cfg['db_name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$cfg['db_name']}`");
        $messages[] = ['ok', "Base de datos `{$cfg['db_name']}` creada/verificada."];

        // ──── TABLAS ─────────────────────────────────────────────────────────

        $tables = [

'usuarios' => "CREATE TABLE IF NOT EXISTS usuarios (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(60) UNIQUE NOT NULL,
    password        VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(150) NOT NULL,
    email           VARCHAR(120),
    rol             ENUM('admin','trafico','operador','consulta') NOT NULL DEFAULT 'operador',
    activo          TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_login    DATETIME NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_rol (rol), INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'clientes' => "CREATE TABLE IF NOT EXISTS clientes (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    nombre   VARCHAR(150) NOT NULL,
    rut      VARCHAR(20),
    contacto VARCHAR(100),
    email    VARCHAR(100),
    telefono VARCHAR(30),
    activo   TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'plantas' => "CREATE TABLE IF NOT EXISTS plantas (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(150) NOT NULL,
    tipo      ENUM('carga','destino','ambos') NOT NULL DEFAULT 'ambos',
    ciudad    VARCHAR(100),
    region    VARCHAR(100),
    direccion VARCHAR(255),
    activo    TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'conductores' => "CREATE TABLE IF NOT EXISTS conductores (
    id                     INT AUTO_INCREMENT PRIMARY KEY,
    nombre                 VARCHAR(200) NOT NULL,
    rut                    VARCHAR(20),
    telefono               VARCHAR(30),
    email                  VARCHAR(100),
    licencia               VARCHAR(20),
    fecha_venc_licencia    DATE NULL,
    activo                 TINYINT(1) NOT NULL DEFAULT 1,
    observaciones          TEXT,
    created_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'tractos' => "CREATE TABLE IF NOT EXISTS tractos (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    patente    VARCHAR(20) UNIQUE NOT NULL,
    marca      VARCHAR(60),
    modelo     VARCHAR(60),
    anio       SMALLINT,
    color      VARCHAR(40),
    activo     TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'semiremolques' => "CREATE TABLE IF NOT EXISTS semiremolques (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    patente    VARCHAR(20) UNIQUE NOT NULL,
    tipo       ENUM('frigorifico','plano','rampla','mixto','otro') NOT NULL DEFAULT 'frigorifico',
    marca      VARCHAR(60),
    modelo     VARCHAR(60),
    anio       SMALLINT,
    activo     TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'personal_trafico' => "CREATE TABLE IF NOT EXISTS personal_trafico (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(200) NOT NULL,
    rut        VARCHAR(20),
    cargo      VARCHAR(100),
    email      VARCHAR(100),
    telefono   VARCHAR(30),
    activo     TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'archivos_programacion' => "CREATE TABLE IF NOT EXISTS archivos_programacion (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    nombre_original   VARCHAR(255) NOT NULL,
    nombre_guardado   VARCHAR(255) NOT NULL,
    cliente_id        INT NULL,
    fecha_subida      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    usuario_id        INT NULL,
    total_viajes      INT DEFAULT 0,
    viajes_importados INT DEFAULT 0,
    viajes_actualizados INT DEFAULT 0,
    estado            ENUM('pendiente','procesado','error') NOT NULL DEFAULT 'pendiente',
    mensaje_error     TEXT,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE SET NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE SET NULL,
    INDEX idx_fecha (fecha_subida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'viajes' => "CREATE TABLE IF NOT EXISTS viajes (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    nro_transporte      VARCHAR(30) NOT NULL,
    cliente_id          INT NULL,
    conductor_id        INT NULL,
    tracto_id           INT NULL,
    semiremolque_id     INT NULL,
    personal_trafico_id INT NULL,
    tipo_carga          VARCHAR(100),
    estado              ENUM('programado','asignado','en_carga','en_transito','entregado','completado','cancelado')
                        NOT NULL DEFAULT 'programado',
    fecha_programada    DATE NULL,
    origen_manual       TINYINT(1) NOT NULL DEFAULT 0,
    archivo_id          INT NULL,
    observaciones       TEXT,
    created_by          INT NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uk_nro_transporte (nro_transporte),
    FOREIGN KEY (cliente_id)          REFERENCES clientes(id)          ON DELETE SET NULL,
    FOREIGN KEY (conductor_id)        REFERENCES conductores(id)        ON DELETE SET NULL,
    FOREIGN KEY (tracto_id)           REFERENCES tractos(id)            ON DELETE SET NULL,
    FOREIGN KEY (semiremolque_id)     REFERENCES semiremolques(id)      ON DELETE SET NULL,
    FOREIGN KEY (personal_trafico_id) REFERENCES personal_trafico(id)   ON DELETE SET NULL,
    FOREIGN KEY (archivo_id)          REFERENCES archivos_programacion(id) ON DELETE SET NULL,
    FOREIGN KEY (created_by)          REFERENCES usuarios(id)           ON DELETE SET NULL,
    INDEX idx_estado (estado),
    INDEX idx_fecha_prog (fecha_programada),
    INDEX idx_cliente (cliente_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'viaje_paradas' => "CREATE TABLE IF NOT EXISTS viaje_paradas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    viaje_id    INT NOT NULL,
    orden       TINYINT NOT NULL DEFAULT 1,
    planta_id   INT NULL,
    planta_nombre VARCHAR(150),
    tipo        ENUM('carga','destino') NOT NULL DEFAULT 'carga',
    fh_citacion DATETIME NULL,
    fh_real     DATETIME NULL COMMENT 'fh_citacion - 1 hora',
    pallet_cg   DECIMAL(6,1) DEFAULT 0,
    pallet_fr   DECIMAL(6,1) DEFAULT 0,
    observaciones TEXT,
    completado  TINYINT(1) NOT NULL DEFAULT 0,
    FOREIGN KEY (viaje_id)  REFERENCES viajes(id)  ON DELETE CASCADE,
    FOREIGN KEY (planta_id) REFERENCES plantas(id) ON DELETE SET NULL,
    INDEX idx_viaje (viaje_id),
    INDEX idx_tipo (tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'tarjetas_emergencia' => "CREATE TABLE IF NOT EXISTS tarjetas_emergencia (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    viaje_id            INT NOT NULL,
    personal_trafico_id INT NULL,
    numero_tarjeta      VARCHAR(60),
    fecha_entrega       DATETIME NULL,
    fecha_devolucion    DATETIME NULL,
    monto_autorizado    DECIMAL(12,0) NULL,
    entregada           TINYINT(1) NOT NULL DEFAULT 0,
    devuelta            TINYINT(1) NOT NULL DEFAULT 0,
    observaciones       TEXT,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (viaje_id)            REFERENCES viajes(id)            ON DELETE CASCADE,
    FOREIGN KEY (personal_trafico_id) REFERENCES personal_trafico(id)  ON DELETE SET NULL,
    INDEX idx_viaje (viaje_id),
    INDEX idx_entregada (entregada),
    INDEX idx_devuelta (devuelta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'logs' => "CREATE TABLE IF NOT EXISTS logs (
    id         BIGINT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    modulo     VARCHAR(60),
    accion     VARCHAR(100),
    detalle    TEXT,
    ip         VARCHAR(45),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_usuario (usuario_id),
    INDEX idx_modulo (modulo),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

'configuraciones' => "CREATE TABLE IF NOT EXISTS configuraciones (
    clave       VARCHAR(100) PRIMARY KEY,
    valor       TEXT,
    descripcion VARCHAR(255),
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

        ]; // end $tables

        foreach ($tables as $name => $sql) {
            $pdo->exec($sql);
            $messages[] = ['ok', "Tabla <strong>{$name}</strong> creada/verificada."];
        }

        // ──── DATOS SEMILLA ──────────────────────────────────────────────────

        // Usuario admin
        $hash = password_hash($cfg['admin_pass'], PASSWORD_DEFAULT);
        $pdo->prepare("INSERT IGNORE INTO usuarios (username, password, nombre_completo, email, rol)
                       VALUES (?, ?, ?, ?, 'admin')")
            ->execute([$cfg['admin_user'], $hash, $cfg['admin_nombre'], $cfg['admin_email']]);
        $messages[] = ['ok', "Usuario admin <strong>{$cfg['admin_user']}</strong> creado."];

        // Cliente Agrosuper
        $pdo->exec("INSERT IGNORE INTO clientes (id, nombre, rut) VALUES (1, 'Agrosuper', '76354771-K')");
        $messages[] = ['ok', 'Cliente Agrosuper creado.'];

        // Plantas de carga Agrosuper
        $plantasSeed = [
            ['Planta Lo Miranda',      'carga', 'Lo Miranda',  'O\'Higgins'],
            ['F. SAN VICENTE',         'carga', 'San Vicente', 'O\'Higgins'],
            ['Planta Rosario',         'carga', 'Rosario',     'O\'Higgins'],
            ['Frigorifico el Milagro', 'carga', 'Talca',       'Maule'],
            ['Pto Montt',              'destino','Puerto Montt','Los Lagos'],
            ['Rancagua',               'destino','Rancagua',    'O\'Higgins'],
            ['Osorno',                 'destino','Osorno',       'Los Lagos'],
            ['Lo Espejo',              'destino','Lo Espejo',    'Metropolitana'],
            ['Castro',                 'destino','Castro',       'Los Lagos'],
            ['CCS_Pto Montt',          'destino','Puerto Montt', 'Los Lagos'],
            ['Pacel_2',                'destino','Santiago',     'Metropolitana'],
        ];
        $stmtP = $pdo->prepare("INSERT IGNORE INTO plantas (nombre, tipo, ciudad, region) VALUES (?,?,?,?)");
        foreach ($plantasSeed as $p) {
            $stmtP->execute($p);
        }
        $messages[] = ['ok', 'Plantas de carga Agrosuper creadas (' . count($plantasSeed) . ').'];

        // Configuraciones base
        $configs = [
            ['HORAS_CITACION', '1', 'Horas a restar de FH Citación para obtener hora real'],
            ['EMPRESA_NOMBRE', 'TRANSPORTES LASAMA LTDA.', 'Nombre de la empresa'],
            ['EMPRESA_RUT',    '76.XXX.XXX-X', 'RUT de la empresa'],
        ];
        $stmtC = $pdo->prepare("INSERT IGNORE INTO configuraciones (clave, valor, descripcion) VALUES (?,?,?)");
        foreach ($configs as $c) $stmtC->execute($c);
        $messages[] = ['ok', 'Configuraciones iniciales creadas.'];

        $installed = true;

    } catch (PDOException $e) {
        $messages[] = ['error', 'Error de base de datos: ' . htmlspecialchars($e->getMessage())];
    } catch (Throwable $e) {
        $messages[] = ['error', 'Error inesperado: ' . htmlspecialchars($e->getMessage())];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalador - Sistema de Cargas LASAMA</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width:680px">
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0"><i class="bi bi-truck"></i> Instalador - Programa de Cargas LASAMA v1.0</h4>
        </div>
        <div class="card-body">

        <?php if ($installed): ?>
            <div class="alert alert-success">
                <h5>✅ Instalación completada correctamente.</h5>
                <p class="mb-0">Elimine o proteja este archivo (<code>install.php</code>) antes de ir a producción.</p>
            </div>
            <a href="login.php" class="btn btn-primary">Ir al Login →</a>
            <hr>
        <?php endif; ?>

        <?php foreach ($messages as [$type, $msg]): ?>
            <div class="alert alert-<?= $type === 'ok' ? 'success' : 'danger' ?> py-2 mb-2 small">
                <?= $msg ?>
            </div>
        <?php endforeach; ?>

        <?php if (!$installed): ?>
        <form method="post">
            <h5 class="mb-3">Configuración de Base de Datos</h5>
            <div class="row g-3">
                <div class="col-md-8"><label class="form-label">Host MySQL</label>
                    <input class="form-control" name="db_host" value="<?= e($cfg['db_host']) ?>"></div>
                <div class="col-md-4"><label class="form-label">Puerto</label>
                    <input class="form-control" name="db_port" value="<?= e($cfg['db_port']) ?>"></div>
                <div class="col-12"><label class="form-label">Nombre de la base de datos</label>
                    <input class="form-control" name="db_name" value="<?= e($cfg['db_name']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Usuario MySQL</label>
                    <input class="form-control" name="db_user" value="<?= e($cfg['db_user']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Contraseña MySQL</label>
                    <input type="password" class="form-control" name="db_pass" value=""></div>
            </div>
            <hr>
            <h5 class="mb-3">Usuario Administrador</h5>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Username</label>
                    <input class="form-control" name="admin_user" value="<?= e($cfg['admin_user']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Contraseña</label>
                    <input type="password" class="form-control" name="admin_pass" placeholder="Min. 8 caracteres"></div>
                <div class="col-md-6"><label class="form-label">Nombre completo</label>
                    <input class="form-control" name="admin_nombre" value="<?= e($cfg['admin_nombre']) ?>"></div>
                <div class="col-md-6"><label class="form-label">Email</label>
                    <input class="form-control" name="admin_email" value="<?= e($cfg['admin_email']) ?>"></div>
            </div>
            <hr>
            <button type="submit" name="instalar" class="btn btn-success btn-lg w-100">
                🚀 Instalar Sistema
            </button>
        </form>
        <?php endif; ?>

        </div>
    </div>
</div>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
</body>
</html>
