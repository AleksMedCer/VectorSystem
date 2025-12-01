<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

function respond(array $data, int $code = 200): void {
  http_response_code($code);
  echo json_encode($data, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
  exit;
}

function read_id(): ?int {
  // Soporta JSON, POST form y GET por comodidad
  $raw = file_get_contents('php://input') ?: '';
  $id = null;
  if ($raw) {
    $j = json_decode($raw, true);
    if (is_array($j) && isset($j['id_encuesta'])) $id = (int)$j['id_encuesta'];
  }
  if (!$id && isset($_POST['id_encuesta'])) $id = (int)$_POST['id_encuesta'];
  if (!$id && isset($_GET['id_encuesta']))  $id = (int)$_GET['id_encuesta'];
  return $id ?: null;
}

function make_token(): string {
  return bin2hex(random_bytes(16)); // 32-hex
}

/* ---------- Auth ---------- */
$uid   = current_user_id();
$roles = array_map('strtolower', current_roles());

if (!$uid || (!in_array('admin',$roles,true) && !in_array('gerente',$roles,true))) {
  respond(['ok'=>false,'error'=>'No autenticado o sin permiso'], 401);
}

$id = read_id();
if (!$id || $id <= 0) respond(['ok'=>false,'error'=>'Parámetros inválidos: id_encuesta'], 400);

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

try {
  $pdo->beginTransaction();

  // Bloquear registro para edición segura
  $sel = $pdo->prepare(
    "SELECT id, titulo, estado, token_publico, id_usuario, id_plantilla, inicia_en, termina_en
     FROM encuestas
     WHERE id = :id
     FOR UPDATE"
  );
  $sel->execute([':id'=>$id]);
  $e = $sel->fetch(PDO::FETCH_ASSOC);
  if (!$e) {
    $pdo->rollBack();
    respond(['ok'=>false,'error'=>'Encuesta no encontrada'], 404);
  }

  // Permisos: admin o dueño
  $esAdmin   = in_array('admin', $roles, true);
  $esGerente = in_array('gerente', $roles, true);

  if (!$esAdmin && $esGerente && (int)$e['id_usuario'] !== (int)$uid) {
    $pdo->rollBack();
    respond(['ok'=>false,'error'=>'No tienes permiso para publicar esta encuesta'], 403);
  }

  // Requisitos mínimos
  if (empty($e['id_plantilla'])) {
    $pdo->rollBack();
    respond(['ok'=>false,'error'=>'No puedes publicar sin plantilla asignada'], 400);
  }

  // Token: si ya existe, lo respetamos; si no, generamos uno
  $token = $e['token_publico'] ?: make_token();

  // Estado -> publicada
  $upd = $pdo->prepare(
    "UPDATE encuestas
       SET estado='publicada',
           token_publico=:t
     WHERE id=:id"
  );
  $upd->execute([':t'=>$token, ':id'=>$id]);

  $pdo->commit();

  respond([
    'ok'            => true,
    'id_encuesta'   => (int)$e['id'],
    'titulo'        => $e['titulo'],
    'estado'        => 'publicada',
    'token_publico' => $token,
  ]);
} catch (Throwable $ex) {
  if ($pdo->inTransaction()) $pdo->rollBack();
  respond(['ok'=>false,'error'=>$ex->getMessage()], 500);
}
