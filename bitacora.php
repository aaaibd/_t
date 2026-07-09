<?php
/**
 * bitacora.php (BONUS)
 * Extra fuera de las 5 opciones obligatorias del menú (Crear/Consultar/
 * Modificar/Eliminar/Cerrar sesión), pero visible como botón solo para
 * administradores. Muestra el requisito 7 (tabla Log).
 */
require __DIR__ . '/conexion.php';
require __DIR__ . '/auth.php';
requerir_admin();

$stmt = $pdo->query("SELECT * FROM log ORDER BY fecha_hora DESC LIMIT 200");
$eventos = $stmt->fetchAll();

$titulo_pagina = 'Bitácora';
$active = 'bitacora';
include __DIR__ . '/header.php';
?>

<div class="page">
  <div class="page-head">
    <div>
      <h1>Bitácora de eventos</h1>
      <p>Tabla <code>log</code>: últimos 200 eventos registrados por el sistema.</p>
    </div>
  </div>

  <div class="card">
    <?php if (count($eventos) === 0): ?>
      <div class="empty-state">Aún no hay eventos registrados.</div>
    <?php else: ?>
      <table class="ledger">
        <thead>
          <tr>
            <th>Fecha/Hora</th>
            <th>Usuario</th>
            <th>Tipo</th>
            <th>Detalle</th>
            <th>IP</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($eventos as $ev): ?>
            <tr>
              <td><?= date('d/m/Y, H:i:s', strtotime($ev['fecha_hora'])) ?></td>
              <td><?= htmlspecialchars($ev['nombre_usuario']) ?></td>
              <td><?= htmlspecialchars($ev['tipo']) ?></td>
              <td><?= htmlspecialchars($ev['detalle'] ?? '') ?></td>
              <td><?= htmlspecialchars($ev['ip_host_cliente'] ?? '') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
