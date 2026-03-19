<?php
require_once __DIR__ . '/config.php';
if (session_status() === PHP_SESSION_NONE) session_start();
registrarLog('auth', 'logout', 'Usuario cerró sesión');
session_destroy();
header('Location: login.php');
exit();
