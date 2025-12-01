<?php
require __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../_session.php'; // proporciona json_out(), require_login() y helpers
use App\Auth\Auth;

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo  = db();
    $auth = new Auth($pdo);
    $auth->requiereLogin();
    if (!$auth->tieneRol('admin')) { json_out(['ok'=>false,'error'=>'Solo admin'], 403); exit; }

    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    $nombre = trim($data['nombre'] ?? '');
    $usuario= trim($data['usuario'] ?? '');
    $correo = trim((string)($data['correo'] ?? '')) ?: null;
    $pass   = (string)($data['contrasena'] ?? '');
    $rol    = trim($data['rol'] ?? 'gerente'); // admin/gerente

    if ($nombre==='' || $usuario==='' || strlen($pass)<6 || !in_array($rol,['admin','gerente'],true)) {
        json_out(['ok'=>false,'error'=>'Datos inválidos'], 422); exit;
    }

    $hash = password_hash($pass, PASSWORD_DEFAULT);

    $pdo->beginTransaction();

    $ins = $pdo->prepare("INSERT INTO usuarios (nombre, usuario, correo, contra, creado_el, actualizado_el)
                          VALUES (?,?,?,?,NOW(),NOW())");
    $ins->execute([$nombre,$usuario,$correo,$hash]);
    $id_usuario = (int)$pdo->lastInsertId();

    // Rol EXCLUSIVO (ON DUPLICATE por si hay índice único)
    $map = $pdo->prepare("INSERT INTO usuarios_roles (id_usuario, id_rol)
                          SELECT :id, r.id FROM roles r WHERE r.slug=:rol
                          ON DUPLICATE KEY UPDATE id_rol=VALUES(id_rol)");
    $map->execute([':id'=>$id_usuario, ':rol'=>$rol]);

    $pdo->commit();
    json_out(['ok'=>true,'id'=>$id_usuario, 'message' => 'Usuario creado correctamente']);
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    // Manejar violaciones de clave única (usuario/correo duplicado)
    if ($e instanceof PDOException) {
        $code = $e->getCode();
        // SQLSTATE '23000' -> constraint violation
        if (str_starts_with((string)$code, '23000') || strpos($e->getMessage(), 'Integrity constraint') !== false) {
            json_out(['ok'=>false,'error'=>'Usuario o correo duplicado'], 409);
        }
    }
    json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
