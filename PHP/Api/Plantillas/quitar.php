<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';
@session_start();

function sesion_actual(): array {
    $u = $_SESSION['user'] ?? ($_SESSION['usuario'] ?? null);
    $uid = null; $roles = [];
    if (is_array($u)) { $uid = $u['id'] ?? null; $roles = $u['roles'] ?? []; }
    if (!$uid) { $uid = $_SESSION['user_id'] ?? null; $roles = $_SESSION['roles'] ?? $roles; }
    if (is_string($roles)) $roles = [$roles];
    return [$uid, array_map('strtolower', $roles)];
}

[$uid, $roles] = sesion_actual();
if (!$uid) { json_out(['ok'=>false,'error'=>'No autenticado'],401); exit; }
$isAdmin = in_array('admin',$roles,true);

$input = json_decode(file_get_contents('php://input'), true) ?: [];
$id_encuesta = (int)($input['id_encuesta'] ?? 0);
if ($id_encuesta <= 0) { json_out(['ok'=>false,'error'=>'Datos incompletos'],422); exit; }

try {
    $pdo = db();
    if (!$isAdmin) {
        $own = $pdo->prepare("SELECT COUNT(*) FROM encuestas WHERE id=:e AND id_usuario=:u");
        $own->execute([':e'=>$id_encuesta, ':u'=>$uid]);
        if (!$own->fetchColumn()) { json_out(['ok'=>false,'error'=>'No autorizado'],403); exit; }
    }

    $up = $pdo->prepare("UPDATE encuestas SET id_plantilla=NULL, actualizado_el=NOW() WHERE id=:e");
    $up->execute([':e'=>$id_encuesta]);
    json_out(['ok'=>true]);
} catch (Throwable $e) {
    json_out(['ok'=>false,'error'=>$e->getMessage()],500);
}
