<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();

// Ya está logueado → dashboard
if (!empty($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare('SELECT id, username, password, nombre_completo, rol, activo FROM usuarios WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && $user['activo'] && password_verify($password, $user['password'])) {
            $_SESSION['user_id']        = $user['id'];
            $_SESSION['username']       = $user['username'];
            $_SESSION['nombre_completo']= $user['nombre_completo'];
            $_SESSION['rol']            = $user['rol'];

            $pdo->prepare('UPDATE usuarios SET ultimo_login = NOW() WHERE id = ?')
                ->execute([$user['id']]);

            registrarLog('auth', 'login', "Usuario {$user['username']} ingresó al sistema");
            redirect('dashboard.php');
        } else {
            $error = 'Usuario o contraseña incorrectos.';
            registrarLog('auth', 'login_fallido', "Intento fallido para: $username");
        }
    } else {
        $error = 'Complete usuario y contraseña.';
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Acceso - <?= e(APP_NAME) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { background: linear-gradient(135deg, #1a3a5c 0%, #2c6ea6 100%); min-height: 100vh; }
.login-card { border: none; border-radius: 12px; box-shadow: 0 8px 40px rgba(0,0,0,.35); }
.login-header { background: #1a3a5c; border-radius: 12px 12px 0 0; }
<?php if (IS_TEST): ?>.test-banner { background:#ffc107; color:#000; font-weight:700; text-align:center; padding:6px; font-size:.85rem; } <?php endif; ?>
</style>
</head>
<body class="d-flex align-items-center justify-content-center">
<?php if (IS_TEST): ?><div class="position-fixed top-0 w-100 test-banner">⚠ AMBIENTE DE PRUEBA</div><?php endif; ?>
<div class="container" style="max-width:420px; margin-top:<?= IS_TEST ? '2rem' : '0' ?>">
    <div class="card login-card">
        <div class="login-header text-white text-center py-4 px-4">
            <i class="bi bi-truck-front-fill fs-1 d-block mb-2"></i>
            <h5 class="fw-bold mb-0">TRANSPORTES LASAMA</h5>
            <small class="text-light opacity-75">Sistema de Programación de Cargas</small>
        </div>
        <div class="card-body px-4 py-4">
            <?php if ($error): ?>
            <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Usuario</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" name="username" class="form-control" value="<?= e($_POST['username'] ?? '') ?>" autofocus required>
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Contraseña</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar
                </button>
            </form>
        </div>
        <div class="card-footer text-center text-muted small py-2">
            v<?= APP_VERSION ?> &nbsp;|&nbsp; <?= date('Y') ?> LASAMA
        </div>
    </div>
</div>
</body>
</html>
