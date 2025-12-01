<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
  @session_start();
}

if (!function_exists('json_out')) {
    function json_out(array $data, int $code = 200): void {
      http_response_code($code);
      header('Content-Type: application/json; charset=utf-8');
      echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
      // Aseguramos que la ejecución termine tras enviar la respuesta JSON
      exit;
    }
}

function current_user(): ?array {
  // Compatibilidad con distintas claves
  $u = $_SESSION['user'] ?? ($_SESSION['usuario'] ?? null);
  if (!is_array($u)) return null;
  return $u;
}

function current_user_id(): ?int {
  $u = current_user();
  if (!$u) return null;
  $id = $u['id'] ?? ($u['user_id'] ?? null);
  return $id ? (int)$id : null;
}

function current_roles(): array {
  $u = current_user();
  $r = $u['roles'] ?? [];
  if (is_string($r)) $r = [$r];
  if (!is_array($r)) $r = [];
  return array_map(static fn($x) => strtolower((string)$x), $r);
}

function require_login(): array {
  $uid = current_user_id();
  $roles = current_roles();
  if (!$uid) {
    json_out(['ok'=>false,'error'=>'No autenticado'], 401);
    exit;
  }
  return [$uid, $roles];
}
