<?php
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth.php';

// Si ya hay sesión activa, no tiene sentido mostrar el login de nuevo.
if (!empty($_SESSION['usuario'])) {
    header('Location: listar.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario  = trim($_POST['usuario'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($usuario === '' || $password === '') {
        $error = 'Debes ingresar usuario y contraseña.';
    } else {
        $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE nombre_usuario = :u");
        $stmt->execute(['u' => $usuario]);
        $u = $stmt->fetch();

        // password_verify compara el texto plano contra el hash bcrypt guardado.
        if ($u && password_verify($password, $u['password_hash'])) {
            $_SESSION['usuario']    = $u['nombre_usuario'];
            $_SESSION['usuario_id'] = $u['id'];
            $_SESSION['rol']        = $u['rol'];

            registrar_log($pdo, LOG_INICIO_SESION, 'Usuario autenticado correctamente', $u['nombre_usuario']);

            header('Location: listar.php');
            exit;
        }

        $error = 'Usuario o contraseña incorrectos.';
    }
}

$titulo_pagina = 'Iniciar sesión';
$active = 'login';
include __DIR__ . '/header.php';
?>

<div class="page">
  <div class="page-head">
    <div>
      <h1>Iniciar sesión</h1>
      <p>Ingresa tus credenciales para acceder al sistema.</p>
    </div>
  </div>

  <?php if (isset($_GET['registrado'])): ?>
    <div class="alert alert-ok">Cuenta creada correctamente. Ya puedes iniciar sesión.</div>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <div class="alert" style="background: var(--color-danger-soft); color: var(--color-danger);">
      <?= htmlspecialchars($error) ?>
    </div>
  <?php endif; ?>

  <form method="post" action="login.php" class="card" style="max-width: 420px;">
    <div class="form-grid">
      <div class="field full">
        <label for="usuario">Usuario</label>
        <input type="text" id="usuario" name="usuario" required autofocus
               value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>">
      </div>
      <div class="field full">
        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required>
      </div>
    </div>
    <div class="form-actions">
      <a href="registro.php" class="btn btn-ghost">Crear cuenta</a>
      <button type="submit" class="btn btn-primary">Ingresar</button>
    </div>
  </form>
</div>

<?php include __DIR__ . '/footer.php'; ?>
