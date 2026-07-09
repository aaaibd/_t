<?php
/**
 * auth.php
 * Funciones centrales de autenticación y bitácora (log).
 * Debe incluirse DESPUÉS de conexion.php (necesita $pdo) y
 * ANTES de header.php (necesita la sesión iniciada antes de
 * cualquier salida HTML).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Tipos de evento estandarizados, tal como pide la bitácora.
const LOG_CREACION_USUARIO   = 'Creación de usuario';
const LOG_INICIO_SESION      = 'Inicio de sesión';
const LOG_CIERRE_SESION      = 'Cierre de sesión';
const LOG_CREAR_REGISTRO     = 'Crear registro';
const LOG_MODIFICAR_REGISTRO = 'Modificar registro';
const LOG_ELIMINAR_REGISTRO  = 'Eliminar registro';
const LOG_CONSULTAR_REGISTRO = 'Consultar registro';

/**
 * Corta la ejecución y redirige a login.php si no hay sesión activa.
 * Debe llamarse ANTES de incluir header.php en toda página protegida.
 */
function requerir_login(): void
{
    if (empty($_SESSION['usuario'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * true si el usuario en sesión tiene rol 'admin'.
 */
function es_admin(): bool
{
    return ($_SESSION['rol'] ?? '') === 'admin';
}

/**
 * Corta la ejecución con 403 si el usuario no es admin.
 * Llama primero a requerir_login() para asegurar que hay sesión.
 */
function requerir_admin(): void
{
    requerir_login();
    if (!es_admin()) {
        http_response_code(403);
        die(
            '<div style="font-family: system-ui; max-width: 640px; margin: 60px auto; ' .
            'padding: 24px; border: 1px solid #f0d0c8; background: #fdf3f0; border-radius: 10px;">' .
            '<h2 style="margin-top:0;">Acceso restringido</h2>' .
            '<p>Esta sección es solo para administradores.</p>' .
            '<p><a href="listar.php">Volver al listado</a></p>' .
            '</div>'
        );
    }
}

/**
 * Inserta un evento en la tabla log (bitácora).
 *
 * @param PDO         $pdo     Conexión activa.
 * @param string      $tipo    Usar una de las constantes LOG_*.
 * @param string      $detalle Tabla(s)/Documento(s) e IDs afectados.
 * @param string|null $usuario Nombre de usuario (por defecto, el de la sesión).
 */
function registrar_log(PDO $pdo, string $tipo, string $detalle, ?string $usuario = null): void
{
    $usuario = $usuario ?? ($_SESSION['usuario'] ?? 'desconocido');
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';

    $stmt = $pdo->prepare(
        "INSERT INTO log (fecha_hora, nombre_usuario, tipo, detalle, ip_host_cliente)
         VALUES (NOW(), :usuario, :tipo, :detalle, :ip)"
    );
    $stmt->execute([
        'usuario' => $usuario,
        'tipo'    => $tipo,
        'detalle' => $detalle,
        'ip'      => $ip,
    ]);
}
