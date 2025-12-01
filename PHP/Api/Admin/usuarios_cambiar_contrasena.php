<?php
// VectorSystem/php/api/admin/usuarios_cambiar_contrasena.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

session_start();

try {
    // ---- Seguridad básica: sesión y rol admin ----
    if (!isset($_SESSION['usuario'])) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'error' => 'No autenticado']);
        exit;
    }
    $roles = $_SESSION['usuario']['roles'] ?? [];
    if (!in_array('admin', $roles, true)) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'error' => 'No autorizado']);
        exit;
    }

    // ---- Carga de helpers / conexión ----
    // Ajusta la ruta si tu bootstrap está en otra carpeta
    require_once __DIR__ . '/../../app/bootstrap.php'; // Debe exponer get_pdo()

    // ---- Entrada JSON ----
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = [];

    $id_usuario       = isset($in['id_usuario']) ? (int)$in['id_usuario'] : 0;
    $nueva_contrasena = trim((string)($in['nueva_contrasena'] ?? ''));

    if ($id_usuario <= 0) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'ID de usuario inválido']);
        exit;
    }
    if (strlen($nueva_contrasena) < 6) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'La contraseña debe tener al menos 6 caracteres']);
        exit;
    }

    // ---- Hash seguro ----
    // BCRYPT (cost 10 por defecto), o ajusta con ['cost' => 12] si lo deseas
    $hash = password_hash($nueva_contrasena, PASSWORD_BCRYPT);

    // ---- Actualización ----
    $pdo = get_pdo(); // desde bootstrap.php
    $sql = "UPDATE usuarios SET contra = :hash, actualizado_el = NOW() WHERE id = :id";
    $st  = $pdo->prepare($sql);
    $st->execute([':hash' => $hash, ':id' => $id_usuario]);

    if ($st->rowCount() < 1) {
        // Puede ser que el ID no exista, o que el hash sea idéntico al anterior
        // No revelamos detalles por seguridad
        echo json_encode(['ok' => true, 'mensaje' => 'Operación completada']);
        exit;
    }

    echo json_encode(['ok' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Error en el servidor']);
}
