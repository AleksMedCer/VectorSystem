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
    session_name('VSSESSID');
    
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Verificar autenticación
    $user_id = current_user_id();
    $roles = current_roles();
    
    if (!$user_id) {
        json_out(['ok'=>false,'error'=>'No autenticado'], 401);
    }

    if (!in_array('admin', $roles)) {
        json_out(['ok'=>false,'error'=>'Se requieren permisos de administrador'], 403);
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['ok'=>false,'error'=>'Método no permitido'], 405);
    }

    // Obtener datos JSON
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!is_array($data)) {
        json_out(['ok'=>false,'error'=>'Datos JSON inválidos'], 400);
    }

    $nombre = trim($data['nombre'] ?? '');
    $usuario = trim($data['usuario'] ?? '');
    $correo = trim((string)($data['correo'] ?? '')) ?: null;
    $pass = (string)($data['contrasena'] ?? '');
    $rol = trim($data['rol'] ?? 'gerente');

    // Validaciones
    if (empty($nombre)) {
        json_out(['ok'=>false,'error'=>'El nombre es obligatorio'], 422);
    }

    if (empty($usuario)) {
        json_out(['ok'=>false,'error'=>'El usuario es obligatorio'], 422);
    }

    if (strlen($pass) < 6) {
        json_out(['ok'=>false,'error'=>'La contraseña debe tener al menos 6 caracteres'], 422);
    }

    if (!in_array($rol, ['admin', 'gerente'])) {
        json_out(['ok'=>false,'error'=>'Rol no válido'], 422);
    }

    $pdo = db();
    
    // Verificar si el usuario ya existe
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE usuario = ?");
    $check->execute([$usuario]);
    if ($check->fetch()) {
        json_out(['ok'=>false,'error'=>'El usuario ya existe'], 409);
    }

    // Verificar si el correo ya existe (si se proporcionó)
    if ($correo) {
        $checkCorreo = $pdo->prepare("SELECT id FROM usuarios WHERE correo = ?");
        $checkCorreo->execute([$correo]);
        if ($checkCorreo->fetch()) {
            json_out(['ok'=>false,'error'=>'El correo ya está registrado'], 409);
        }
    }

    // Crear hash de contraseña
    $hash = password_hash($pass, PASSWORD_DEFAULT);

    // Insertar usuario
    $ins = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, correo, contra, creado_el, actualizado_el) VALUES (?, ?, ?, ?, NOW(), NOW())");
    $ins->execute([$nombre, $usuario, $correo, $hash]);
    $id_usuario = (int)$pdo->lastInsertId();

    // Obtener ID del rol
    $getRol = $pdo->prepare("SELECT id FROM roles WHERE slug = ?");
    $getRol->execute([$rol]);
    $id_rol = $getRol->fetchColumn();

    if (!$id_rol) {
        $pdo->prepare("DELETE FROM usuarios WHERE id = ?")->execute([$id_usuario]);
        json_out(['ok'=>false,'error'=>'Rol no encontrado'], 500);
    }

    // Asignar rol
    $map = $pdo->prepare("INSERT INTO usuarios_roles (id_usuario, id_rol) VALUES (?, ?)");
    $map->execute([$id_usuario, $id_rol]);

    json_out(['ok'=>true, 'id'=>$id_usuario, 'message'=>'Usuario creado correctamente']);
    
} catch (Throwable $e) {
    json_out(['ok'=>false,'error'=>'Error: ' . $e->getMessage()], 500);
}