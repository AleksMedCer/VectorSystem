<?php
require __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../_session.php'; // helpers: json_out(), require_login(), current_user_id(), etc.
use App\Auth\Auth;

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('json_out')) {
    function json_out($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

try {
    $pdo  = db();
    $auth = new Auth($pdo);
    $auth->requiereLogin();
    if (!$auth->tieneRol('admin')) { json_out(['ok'=>false,'error'=>'Solo admin'],403); exit; }

    $data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
    $id_usuario = (int)($data['id_usuario'] ?? 0);
    if ($id_usuario <= 0) { json_out(['ok'=>false,'error'=>'ID inválido'],422); exit; }

    // Traer usuario objetivo
    $u = $pdo->prepare("SELECT id, usuario FROM usuarios WHERE id=?");
    $u->execute([$id_usuario]);
    $target = $u->fetch();
    if (!$target) { json_out(['ok'=>false,'error'=>'Usuario no existe'],404); exit; }

    // 1) Proteger al primer admin
    if ($target['id'] == 1 || $target['usuario'] === 'admin') {
        json_out(['ok'=>false,'error'=>'No se puede eliminar al primer administrador'], 403);
        exit;
    }

    // 2) (Opcional) Evitar auto-eliminación
    $yo = $auth->user();
    if ((int)$yo['id'] === (int)$target['id']) {
        json_out(['ok'=>false,'error'=>'No puedes eliminar tu propia cuenta'], 403);
        exit;
    }

    // Borrar (FKs en cascada se encargan de usuarios_roles si lo configuraste así;
    // si no, elimina primero de la pivot)
    $pdo->beginTransaction();
    $pdo->prepare("DELETE FROM usuarios_roles WHERE id_usuario=?")->execute([$id_usuario]);
    $pdo->prepare("DELETE FROM usuarios WHERE id=?")->execute([$id_usuario]);
    $pdo->commit();

    json_out(['ok'=>true, 'message' => 'Usuario eliminado correctamente']);
} catch (\Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok'=>false,'error'=>$e->getMessage()], 500);
}
