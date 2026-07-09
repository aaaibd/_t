<?php
// $active define qué item del menú se marca como activo en cada página
$active = $active ?? '';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$logueado = !empty($_SESSION['usuario']);
$rol = $_SESSION['rol'] ?? '';
$es_admin = $rol === 'admin';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= isset($titulo_pagina) ? htmlspecialchars($titulo_pagina) . ' · ' : '' ?>Inventario</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="topbar">
  <div class="topbar-inner">
    <div class="brand">
      <span class="brand-mark">📒 Inventario</span>
      <span class="brand-tag">Gestión de productos</span>
    </div>
    <nav class="nav">
      <?php if ($logueado): ?>
        <?php if ($es_admin): ?>
          <a href="crear.php" class="<?= $active === 'crear' ? 'active' : '' ?>">Crear</a>
        <?php endif; ?>
        <a href="listar.php" class="<?= $active === 'listar' ? 'active' : '' ?>">Consultar</a>
        <?php if ($es_admin): ?>
          <a href="listar.php?modo=modificar" class="<?= $active === 'modificar' ? 'active' : '' ?>">Modificar</a>
          <a href="listar.php?modo=eliminar" class="<?= $active === 'eliminar' ? 'active' : '' ?>">Eliminar</a>
          <a href="bitacora.php" class="<?= $active === 'bitacora' ? 'active' : '' ?>">Bitácora</a>
          <a href="usuarios.php" class="<?= $active === 'usuarios' ? 'active' : '' ?>">Usuarios</a>
        <?php endif; ?>
        <span style="color: var(--color-ink-muted); padding: 0 6px;">👤 <?= htmlspecialchars($_SESSION['usuario']) ?> <em style="opacity:.7;">(<?= htmlspecialchars($rol) ?>)</em></span>
        <a href="logout.php">Cerrar sesión</a>
      <?php else: ?>
        <a href="login.php" class="<?= $active === 'login' ? 'active' : '' ?>">Iniciar sesión</a>
        <a href="registro.php" class="<?= $active === 'registro' ? 'active' : '' ?>">Registrarse</a>
      <?php endif; ?>
    </nav>
  </div>
</div>
