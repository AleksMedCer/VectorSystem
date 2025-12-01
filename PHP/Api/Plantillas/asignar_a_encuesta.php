<?php
require __DIR__ . '/../../app/bootstrap.php';
use App\Auth\Auth;

$auth = new Auth(db());
$auth->requiereLogin();
if (!$auth->tieneRol('admin') && !$auth->tieneRol('gerente')) { json_out(['error'=>'Solo admin o gerente'],403); exit; }

$data = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$id_encuesta = (int)($data['id_encuesta'] ?? 0);
$id_plantilla= isset($data['id_plantilla']) && $data['id_plantilla']!=='' ? (int)$data['id_plantilla'] : null;
if ($id_encuesta<=0) { json_out(['error'=>'id_encuesta inválido'],422); exit; }

$pdo = db();
$stm = $pdo->prepare("UPDATE encuestas SET id_plantilla = :p, updated_at=NOW() WHERE id=:id");
$stm->execute([':p'=>$id_plantilla, ':id'=>$id_encuesta]);

json_out(['ok'=>true,'rows'=>$stm->rowCount()]);
