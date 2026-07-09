<?php
/**
 * usuarios.php (BONUS, admin-only)
 * Permite a un administrador crear nuevos usuarios eligiendo su rol
 * (cliente/admin) y cambiar el rol de usuarios ya existentes, sin
 * necesidad de tocar la base de datos por consola.
 */
require __DIR__ . '/conexion.php';
require __DIR__ . '/auth.php';
requerir_admin();

$errores = [];
$exito = '';

// --- Crear un nuevo usuario ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'crear') {
    $nombre_usuario  = trim($_POST['usuario'] ?? '');
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $rol             = ($_POST['rol'] ?? '') === 'admin' ? 'admin' : 'cliente';
    $password        = $_POST['password'] ?? '';
    $password2       = $_POST['password2'] ?? '';

    if ($nombre_usuario === '') {
        $errores[] = 'El nombre de usuario es obligatorio.';
    }
    if (strlen($password) < 6) {
        $errores[] = 'La contraseña debe tener al menos 6 caracteres.';
    }
    if ($password !== $password2) {
        $errores[] = 'Las contraseñas no coinciden.';
    }

    if (count($errores) === 0) {
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE nombre_usuario = :u");
        $stmt->execute(['u' => $nombre_usuario]);
        if ($stmt->fetch()) {
            $errores[] = 'Ese nombre de usuario ya existe.';
        }
    }

    if (count($errores) === 0) {
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare(
            "INSERT INTO usuarios (nombre_usuario, password_hash, nombre_completo, rol)
             VALUES (:u, :p, :n, :r) RETURNING id"
        );
        $stmt->execute([
            'u' => $nombre_usuario,
            'p' => $hash,
            'n' => $nombre_completo,
            'r' => $rol,
        ]);
        $nuevoId = $stmt->fetchColumn();

        registrar_log($pdo, LOG_CREACION_USUARIO, "Tabla usuarios, ID {$nuevoId}, rol {$rol} (creado por " . $_SESSION['usuario'] . ')');

        $exito = "Usuario \"{$nombre_usuario}\" creado con rol {$rol}.";
    }
}

// --- Cambiar el rol de un usuario existente ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'cambiar_rol') {
    $id        = (int) ($_POST['id'] ?? 0);
    $nuevo_rol = ($_POST['nuevo_rol'] ?? '') === 'admin' ? 'admin' : 'cliente';

    if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
        $errores[] = 'No puedes cambiar tu propio rol.';
    } elseif ($id > 0) {
        $stmt = $pdo->prepare("UPDATE usuarios SET rol = :rol WHERE id = :id");
        $stmt->execute(['rol' => $nuevo_rol, 'id' => $id]);

        registrar_log($pdo, LOG_MODIFICAR_REGISTRO, "Tabla usuarios, ID {$id}, rol cambiado a {$nuevo_rol}");

        $exito = 'Rol actualizado correctamente.';
    }
}

// --- Eliminar un usuario existente ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['accion'] ?? '') === 'eliminar') {
    $id = (int) ($_POST['id'] ?? 0);

    if ($id === (int) ($_SESSION['usuario_id'] ?? 0)) {
        $errores[] = 'No puedes eliminar tu propia cuenta.';
    } elseif ($id > 0) {
        $stmt = $pdo->prepare("SELECT nombre_usuario, rol FROM usuarios WHERE id = :id");
        $stmt->execute(['id' => $id]);
        $objetivo = $stmt->fetch();

        if (!$objetivo) {
            $errores[] = 'Ese usuario ya no existe.';
        } elseif ($objetivo['rol'] === 'admin') {
            $totalAdmins = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin'")->fetchColumn();
            if ($totalAdmins <= 1) {
                $errores[] = 'No puedes eliminar al único administrador del sistema.';
            }
        }

        if (count($errores) === 0) {
            $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id");
            $stmt->execute(['id' => $id]);

            registrar_log($pdo, LOG_ELIMINAR_REGISTRO, "Tabla usuarios, ID {$id} ({$objetivo['nombre_usuario']})");

            $exito = "Usuario \"{$objetivo['nombre_usuario']}\" eliminado.";
        }
    }
}

$usuarios = $pdo->query(
    "SELECT id, nombre_usuario, nombre_completo, rol, fecha_creacion FROM usuarios ORDER BY id"
)->fetchAll();

$titulo_pagina = 'Usuarios';
$active = 'usuarios';
include __DIR__ . '/header.php';
?>

<div class="page">
  <div class="page-head">
    <div>
      <h1>Gestión de usuarios</h1>
      <p>Crea nuevos usuarios y administra qué cuentas tienen rol de administrador.</p>
    </div>
  </div>

  <?php if ($exito !== ''): ?>
    <div class="alert alert-ok"><?= htmlspecialchars($exito) ?></div>
  <?php endif; ?>

  <?php if (count($errores) > 0): ?>
    <div class="alert" style="background: var(--color-danger-soft); color: var(--color-danger);">
      <?php foreach ($errores as $e) echo '<div>• ' . htmlspecialchars($e) . '</div>'; ?>
    </div>
  <?php endif; ?>

  <div class="card" style="margin-bottom:24px;">
    <h2 style="font-size:1.05rem; margin-top:0;">Crear nuevo usuario</h2>
    <form method="post" action="usuarios.php">
      <input type="hidden" name="accion" value="crear">
      <div class="form-grid">
        <div class="field">
          <label for="usuario">Usuario *</label>
          <input type="text" id="usuario" name="usuario" required>
        </div>
        <div class="field">
          <label for="nombre_completo">Nombre completo</label>
          <input type="text" id="nombre_completo" name="nombre_completo">
        </div>
        <div class="field">
          <label for="password">Contraseña *</label>
          <input type="password" id="password" name="password" required minlength="6">
        </div>
        <div class="field">
          <label for="password2">Repetir contraseña *</label>
          <input type="password" id="password2" name="password2" required minlength="6">
        </div>
        <div class="field">
          <label for="rol">Rol *</label>
          <select id="rol" name="rol" style="width:100%; padding:10px 12px; border:1px solid var(--color-border); border-radius:8px; font-family:inherit;">
            <option value="cliente">Cliente</option>
            <option value="admin">Administrador</option>
          </select>
        </div>
      </div>
      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Crear usuario</button>
      </div>
    </form>
  </div>

  <div class="card">
    <h2 style="font-size:1.05rem; margin-top:0;">Usuarios existentes</h2>
    <table class="ledger">
      <thead>
        <tr>
          <th>ID</th>
          <th>Usuario</th>
          <th>Nombre completo</th>
          <th>Rol</th>
          <th>Creado</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($usuarios as $u): ?>
          <tr>
            <td>#<?= (int) $u['id'] ?></td>
            <td><?= htmlspecialchars($u['nombre_usuario']) ?></td>
            <td><?= htmlspecialchars($u['nombre_completo'] ?? '') ?></td>
            <td><span class="pill <?= $u['rol'] === 'admin' ? 'pill-ok' : 'pill-low' ?>"><?= htmlspecialchars($u['rol']) ?></span></td>
            <td><?= date('d/m/Y', strtotime($u['fecha_creacion'])) ?></td>
            <td>
              <?php if ((int) $u['id'] === (int) ($_SESSION['usuario_id'] ?? 0)): ?>
                <span style="color:var(--color-ink-muted); font-size:0.82rem;">(tú)</span>
              <?php else: ?>
                <form method="post" action="usuarios.php" style="display:inline;">
                  <input type="hidden" name="accion" value="cambiar_rol">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <input type="hidden" name="nuevo_rol" value="<?= $u['rol'] === 'admin' ? 'cliente' : 'admin' ?>">
                  <button type="submit" class="btn btn-ghost btn-sm">
                    <?= $u['rol'] === 'admin' ? 'Quitar admin' : 'Hacer admin' ?>
                  </button>
                </form>
                <form method="post" action="usuarios.php" style="display:inline;"
                      onsubmit="return confirm('¿Eliminar al usuario «<?= htmlspecialchars($u['nombre_usuario'], ENT_QUOTES) ?>»? Esta acción no se puede deshacer.');">
                  <input type="hidden" name="accion" value="eliminar">
                  <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Eliminar</button>
                </form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>
