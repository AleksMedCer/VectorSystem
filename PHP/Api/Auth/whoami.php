<?php
declare(strict_types=1);
require_once __DIR__ . '/../_session.php';

$u = current_user();
if (!$u) {
  json_out(['ok'=>true,'usuario'=>null]);
  exit;
}
json_out(['ok'=>true,'usuario'=>[
  'id'      => $u['id'] ?? ($u['user_id'] ?? null),
  'nombre'  => $u['nombre'] ?? '',
  'usuario' => $u['usuario'] ?? '',
  'correo'  => $u['correo'] ?? null,
  'roles'   => current_roles(),
]]);
