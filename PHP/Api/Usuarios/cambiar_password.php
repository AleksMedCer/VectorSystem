<?php
// Ruta correcta al _session.php
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../_session.php'; // Ahora está en el directorio padre

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('json_out')) {
    function json_out($data, $code = 200) {
        http_response_code($code);
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

try {
    // INICIALIZACIÓN DE SESIÓN
    // Sólo cambiar el nombre de la sesión si no hay una sesión activa —
    // llamar a session_name() cuando ya hay una sesión activa produce
    // una warning que rompe la respuesta JSON.
    if (session_status() === PHP_SESSION_NONE) {
        session_name('VSSESSID');
        session_start();
    }

    // Verificar autenticación
    $user_id = current_user_id();
    $roles = current_roles();
    
    if (!$user_id) {
        json_out(['ok'=>false,'error'=>'No autenticado'], 401);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['ok'=>false,'error'=>'Método no permitido'], 405);
    }

    // Obtener datos JSON
    $input = file_get_contents('php://input');
    $body = json_decode($input, true);
    
    if (!is_array($body)) {
        json_out(['ok'=>false,'error'=>'Datos JSON inválidos'], 400);
    }

    $id_usuario = (int)($body['id_usuario'] ?? 0);
    $nueva_contrasena = (string)($body['nueva_contrasena'] ?? '');
    $contrasena_actual = (string)($body['contrasena_actual'] ?? '');

    // Validaciones básicas
    if (strlen($nueva_contrasena) < 6) {
        json_out(['ok'=>false,'error'=>'La nueva contraseña debe tener al menos 6 caracteres'], 422);
    }

    // Si el ID es 0, usar el usuario actual
    if ($id_usuario === 0) {
        $id_usuario = $user_id;
    }

    $pdo = db();
    
    // Verificar que el usuario existe
    $stm = $pdo->prepare("SELECT id, contra FROM usuarios WHERE id = ?");
    $stm->execute([$id_usuario]);
    $usuario = $stm->fetch(PDO::FETCH_ASSOC);
    
    if (!$usuario) {
        json_out(['ok'=>false,'error'=>'Usuario no encontrado'], 404);
    }

    // Si está cambiando su propia contraseña, verificar la contraseña actual
    if ($id_usuario === $user_id) {
        if (empty($contrasena_actual)) {
            json_out(['ok'=>false,'error'=>'La contraseña actual es requerida'], 422);
        }

        $hash_actual = $usuario['contra'];
        $contrasena_valida = false;

        // Verificar contra diferentes tipos de hash
        if (password_verify($contrasena_actual, $hash_actual)) {
            $contrasena_valida = true;
        } elseif (md5($contrasena_actual) === $hash_actual) {
            $contrasena_valida = true;
        } elseif (sha1($contrasena_actual) === $hash_actual) {
            $contrasena_valida = true;
        }

        if (!$contrasena_valida) {
            json_out(['ok'=>false,'error'=>'La contraseña actual es incorrecta'], 401);
        }
    } else {
        // Si está cambiando contraseña de otro usuario, verificar permisos de admin
        if (!in_array('admin', $roles)) {
            json_out(['ok'=>false,'error'=>'No tienes permisos para cambiar contraseñas de otros usuarios'], 403);
        }
    }

    // Actualizar contraseña
    $nuevoHash = password_hash($nueva_contrasena, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE usuarios SET contra = ?, actualizado_el = NOW() WHERE id = ?");
    $upd->execute([$nuevoHash, $id_usuario]);

    json_out(['ok'=>true, 'message'=>'Contraseña actualizada correctamente']);

} catch (Throwable $e) {
    json_out(['ok'=>false,'error'=>'Error: ' . $e->getMessage()], 500);
}