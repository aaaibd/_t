<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';
requerir_login();

registrar_log($pdo, LOG_CIERRE_SESION, 'Cierre de sesión de usuario');

$_SESSION = [];
session_unset();
session_destroy();

header('Location: login.php');
exit;
