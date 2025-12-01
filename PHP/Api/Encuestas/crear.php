<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

@session_start();
function me() { 
  $u = $_SESSION['user'] ?? ($_SESSION['usuario'] ?? null);
  if (!$u) return [null, []];
  $roles = $u['roles'] ?? [];
  if (is_string($roles)) $roles = [$roles];
  return [$u['id'] ?? null, array_map('strtolower',$roles)];
}

[$uid,$roles] = me();
if (!$uid) { json_out(['ok'=>false,'error'=>'No autenticado'],401); exit; }

$in = json_decode(file_get_contents('php://input'), true) ?? [];
$titulo = trim((string)($in['titulo'] ?? ''));
$descripcion = trim((string)($in['descripcion'] ?? ''));
$estado = in_array(($in['estado'] ?? 'borrador'), ['borrador','publicada','archivada'], true) ? $in['estado'] : 'borrador';
$inicia_en = $in['inicia_en'] ?: null;   // 'YYYY-mm-dd HH:ii:ss' o null
$termina_en= $in['termina_en'] ?: null;
$id_plantilla = $in['id_plantilla'] ?? null;

if ($titulo === '') { json_out(['ok'=>false,'error'=>'Título requerido'],422); exit; }

try{
  $pdo = db();
  $sql = "INSERT INTO encuestas (id_usuario, titulo, descripcion, estado, inicia_en, termina_en, id_plantilla)
          VALUES (:uid,:t,:d,:e,:ini,:fin,:tpl)";
  $st = $pdo->prepare($sql);
  $st->execute([
    ':uid'=>$uid, ':t'=>$titulo, ':d'=>$descripcion ?: null, ':e'=>$estado,
    ':ini'=>$inicia_en, ':fin'=>$termina_en, ':tpl'=>$id_plantilla ?: null
  ]);
  json_out(['ok'=>true,'id_encuesta'=>$pdo->lastInsertId()]);
}catch(Throwable $e){
  json_out(['ok'=>false,'error'=>$e->getMessage()],500);
}
