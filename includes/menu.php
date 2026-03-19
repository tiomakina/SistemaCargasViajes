<?php
function mostrarMenu() {
    $rol = $_SESSION['rol'] ?? '';
    $nombre = $_SESSION['nombre_completo'] ?? $_SESSION['username'] ?? '';
    $base = APP_URL;
    ?>
    <?php if (IS_TEST): ?>
    <div class="alert alert-warning text-center py-1 mb-0 rounded-0 fw-bold small">
        ⚠ AMBIENTE DE PRUEBA — Los datos aquí no son de producción
    </div>
    <?php endif; ?>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand fw-bold" href="<?= $base ?>dashboard.php">
                <i class="bi bi-truck-front-fill me-1"></i> LASAMA Cargas
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navMain">
                <ul class="navbar-nav me-auto">

                    <!-- Dashboard -->
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base ?>dashboard.php">
                            <i class="bi bi-speedometer2"></i> Dashboard
                        </a>
                    </li>

                    <!-- Viajes -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-calendar3"></i> Viajes
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $base ?>viajes/index.php">
                                <i class="bi bi-list-ul"></i> Todos los Viajes</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>viajes/index.php?estado=programado">
                                <i class="bi bi-clock"></i> Programados</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>viajes/index.php?estado=asignado">
                                <i class="bi bi-person-check"></i> Asignados</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>viajes/index.php?estado=en_transito">
                                <i class="bi bi-truck"></i> En Tránsito</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <?php if (in_array($rol, ['admin','trafico'])): ?>
                            <li><a class="dropdown-item" href="<?= $base ?>viajes/nuevo.php">
                                <i class="bi bi-plus-circle"></i> Nuevo Viaje Manual</a></li>
                            <?php endif; ?>
                        </ul>
                    </li>

                    <!-- Programación (importar archivo) -->
                    <?php if (in_array($rol, ['admin','trafico'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-file-earmark-arrow-up"></i> Programación
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $base ?>programacion/subir.php">
                                <i class="bi bi-upload"></i> Subir Archivo</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>programacion/historial.php">
                                <i class="bi bi-clock-history"></i> Historial de Archivos</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Tarjetas de emergencia -->
                    <?php if (in_array($rol, ['admin','trafico','operador'])): ?>
                    <li class="nav-item">
                        <a class="nav-link" href="<?= $base ?>tarjetas/index.php">
                            <i class="bi bi-credit-card-2-front"></i> Tarjetas
                        </a>
                    </li>
                    <?php endif; ?>

                    <!-- Informes -->
                    <?php if (in_array($rol, ['admin','trafico'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-graph-up"></i> Informes
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $base ?>informes/general.php">
                                <i class="bi bi-file-bar-graph"></i> Informe General</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>informes/general.php?export=excel">
                                <i class="bi bi-file-excel"></i> Exportar Excel</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>

                    <!-- Maestros -->
                    <?php if ($rol === 'admin'): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-gear"></i> Maestros
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/conductores.php">
                                <i class="bi bi-people"></i> Conductores</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/tractos.php">
                                <i class="bi bi-truck-front"></i> Tractos</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/semiremolques.php">
                                <i class="bi bi-truck"></i> Semiremolques</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/plantas.php">
                                <i class="bi bi-building"></i> Plantas / Destinos</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/clientes.php">
                                <i class="bi bi-briefcase"></i> Clientes</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/personal_trafico.php">
                                <i class="bi bi-headset"></i> Personal de Tráfico</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="<?= $base ?>maestros/usuarios.php">
                                <i class="bi bi-person-gear"></i> Usuarios</a></li>
                            <li><a class="dropdown-item" href="<?= $base ?>backup/index.php">
                                <i class="bi bi-database-down"></i> Respaldo BD</a></li>
                        </ul>
                    </li>
                    <?php endif; ?>

                </ul>

                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <span class="navbar-text me-3 small">
                            <i class="bi bi-person-circle"></i>
                            <?= e($nombre) ?> <span class="badge bg-secondary ms-1"><?= e($rol) ?></span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-danger btn-sm" href="<?= $base ?>logout.php">
                            <i class="bi bi-box-arrow-right"></i> Salir
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <?php
}
