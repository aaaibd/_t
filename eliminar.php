<?php
require __DIR__ . '/conexion.php';
require __DIR__ . '/auth.php';
requerir_admin();

$id = (int) ($_GET['id'] ?? 0);

if ($id > 0) {
    $stmt = $pdo->prepare("DELETE FROM productos WHERE id = :id");
    $stmt->execute(['id' => $id]);

    registrar_log($pdo, LOG_ELIMINAR_REGISTRO, "Tabla productos, ID {$id}");
}

header('Location: listar.php?ok=eliminado');
exit;
