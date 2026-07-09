<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

if (!empty($_SESSION['usuario'])) {
    header('Location: listar.php');
    exit;
}

$errores = [];
$valores = ['usuario' => '', 'nombre_completo' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $valores['usuario']         = trim($_POST['usuario'] ?? '');
    $valores['nombre_completo'] = trim($_POST['nombre_completo'] ?? '');
    $password  = $_POST['password'] ?? '';
    $password2 = $_POST['password2'] ?? '';

    if ($valores['usuario'] === '') {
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
        $stmt->execute(['u' => $valores['usuario']]);
        if ($stmt->fetch()) {
            $errores[] = 'Ese nombre de usuario ya existe.';
        }
    }

    if (count($errores) === 0) {
        // password_hash() con bcrypt: la contraseña jamás se guarda en texto plano.
        $hash = password_hash($password, PASSWORD_BCRYPT);

        $stmt = $pdo->prepare(
            "INSERT INTO usuarios (nombre_usuario, password_hash, nombre_completo)
             VALUES (:u, :p, :n) RETURNING id"
        );
        $stmt->execute([
            'u' => $valores['usuario'],
            'p' => $hash,
            'n' => $valores['nombre_completo'],
        ]);
        $nuevoId = $stmt->fetchColumn();

        registrar_log($pdo, LOG_CREACION_USUARIO, "Tabla usuarios, ID {$nuevoId}", $valores['usuario']);

        header('Location: login.php?registrado=1');
        exit;
    }
}

$titulo_pagina = 'Registro de usuario';
$active = 'registro';
include __DIR__ . '/header.php';
?>

<div class="page">
  <div class="page-head">
    <div>
      <h1>Crear cuenta</h1>
      <p>Registra un nuevo usuario para acceder al sistema.</p>
    </div>
  </div>

  <?php if (count($errores) > 0): ?>
    <div class="alert" style="background: var(--color-danger-soft); color: var(--color-danger);">
      <?php foreach ($errores as $e) echo '<div>• ' . htmlspecialchars($e) . '</div>'; ?>
    </div>
  <?php endif; ?>

  <form method="post" action="registro.php" class="card" style="max-width: 420px;">
    <div class="form-grid">
      <div class="field full">
        <label for="usuario">Usuario *</label>
        <input type="text" id="usuario" name="usuario" required
               value="<?= htmlspecialchars($valores['usuario']) ?>">
      </div>
      <div class="field full">
        <label for="nombre_completo">Nombre completo</label>
        <input type="text" id="nombre_completo" name="nombre_completo"
               value="<?= htmlspecialchars($valores['nombre_completo']) ?>">
      </div>
      <div class="field full">
        <label for="password">Contraseña *</label>
        <input type="password" id="password" name="password" required minlength="6">
      </div>
      <div class="field full">
        <label for="password2">Repetir contraseña *</label>
        <input type="password" id="password2" name="password2" required minlength="6">
      </div>
    </div>
    <div class="form-actions">
      <a href="login.php" class="btn btn-ghost">Ya tengo cuenta</a>
      <button type="submit" class="btn btn-primary">Registrarme</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
