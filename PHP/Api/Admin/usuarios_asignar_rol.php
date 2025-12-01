<?php
require __DIR__ . '/../../app/bootstrap.php';
use App\Auth\Auth;

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo  = db();
    $auth = new Auth($pdo);
    $auth->requiereLogin();
    if (!$auth->tieneRol('admin')) { json_out(['ok'=>false,'error'=>'Solo admin'], 403); exit; }

    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $id_usuario = (int)($data['id_usuario'] ?? 0);
    $rol        = trim($data['rol'] ?? ''); // 'admin' | 'gerente'

    if ($id_usuario <= 0 || !in_array($rol, ['admin','gerente'], true)) {
        json_out(['ok'=>false,'error'=>'Datos inválidos'], 422); exit;
    }

    // (Opcional) No permitir degradar al primer admin si no eres el mismo
    // Traer usuario objetivo
    $u = $pdo->prepare("SELECT id, usuario FROM usuarios WHERE id = ?");
    $u->execute([$id_usuario]);
    $target = $u->fetch();
    if (!$target) { json_out(['ok'=>false,'error'=>'Usuario no existe'],404); exit; }

    // Si el objetivo es el primer admin (id=1) y el rol nuevo NO es admin,
    // bloquea (para que no lo degraden).
    if ($id_usuario === 1 && $rol !== 'admin') {
        json_out(['ok'=>false,'error'=>'No se puede cambiar el rol del primer administrador'], 403);
        exit;
    }

    // Upsert exclusivo: gracias a UNIQUE(id_usuario)
    $sql = "INSERT INTO usuarios_roles (id_usuario, id_rol)
            SELECT :id_usuario, r.id FROM roles r WHERE r.slug = :rol
            ON DUPLICATE KEY UPDATE id_rol = VALUES(id_rol)";
    $stm = $pdo->prepare($sql);
    $stm->execute([':id_usuario'=>$id_usuario, ':rol'=>$rol]);

    json_out(['ok'=>true]);
} catch (\Throwable $e) {
    json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
