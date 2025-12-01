<?php
declare(strict_types=1);

require_once __DIR__ . '/../_session.php';
require_once __DIR__ . '/../db.php';

header('Content-Type: application/json; charset=utf-8');

try {
  $input = json_decode(file_get_contents('php://input'), true) ?? [];
  $usuario     = trim((string)($input['usuario'] ?? ''));
  $contrasena  = (string)($input['contrasena'] ?? '');
  $perfilDeseado = strtolower((string)($input['perfil'] ?? '')); // 'admin' | 'gerente' | ''

  if ($usuario === '' || $contrasena === '') {
    http_response_code(400);
    echo json_encode(['ok'=>false,'error'=>'Usuario y contraseña son obligatorios']); exit;
  }

  $pdo = db();
  // 1) Buscar usuario
  $st = $pdo->prepare("SELECT id, nombre, usuario, correo, contra FROM usuarios WHERE usuario = :u LIMIT 1");
  $st->execute([':u'=>$usuario]);
  $u = $st->fetch();
  if (!$u) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Credenciales inválidas']); exit; }

  // 2) Verificar password hash
  if (!password_verify($contrasena, (string)$u['contra'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Credenciales inválidas']); exit;
  }

  // 3) Roles del usuario
  $st = $pdo->prepare("
    SELECT COALESCE(r.slug, LOWER(r.nombre)) AS rol
    FROM usuarios_roles ur
    JOIN roles r ON r.id = ur.id_rol
    WHERE ur.id_usuario = :id
  ");
  $st->execute([':id' => (int)$u['id']]);
  $roles = array_map(fn($x)=> strtolower((string)$x['rol']), $st->fetchAll() ?: []);
  $roles = array_values(array_unique($roles));

  // 4) Si pidió perfil específico, validar
  if ($perfilDeseado !== '' && !in_array($perfilDeseado, $roles, true)) {
    http_response_code(403);
    echo json_encode(['ok'=>false,'error'=>'No autorizado para el perfil solicitado']); exit;
  }

  // 5) Guardar sesión
  $_SESSION['user'] = [
    'id'      => (int)$u['id'],
    'usuario' => (string)$u['usuario'],
    'nombre'  => (string)$u['nombre'],
    'correo'  => $u['correo'],
    'roles'   => $roles,
  ];

  // 6) Redirección sugerida
  $redir = null;
  if ($perfilDeseado === 'admin' || in_array('admin', $roles, true)) {
    $redir = '/VectorSystem/html/dashboard_admin.html';
  } elseif ($perfilDeseado === 'gerente' || in_array('gerente', $roles, true)) {
    $redir = '/VectorSystem/html/dashboard_gerente.html';
  } else {
    $redir = '/VectorSystem/html/dashboard.html';
  }

  echo json_encode(['ok'=>true,'redirect'=>$redir, 'roles'=>$roles]);

} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false,'error'=>$e->getMessage()]);
}
