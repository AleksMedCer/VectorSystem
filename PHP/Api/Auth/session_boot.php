<?php
declare(strict_types=1);

function vs_session_boot(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    session_name('VSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function current_user(): ?array {
    vs_session_boot();
    return $_SESSION['user'] ?? null;
}

function current_user_id(): ?int {
    $u = current_user();
    return $u ? (int)($u['id'] ?? null) : null;
}

function current_roles(): array {
    $u = current_user();
    return $u ? ($u['roles'] ?? []) : [];
}

function require_login(): array {
    $uid = current_user_id();
    $roles = current_roles();
    
    if (!$uid) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>false,'error'=>'No autentificado']);
        exit;
    }
    
    return [$uid, $roles];
}

if (!function_exists('json_out')) {
    function json_out($data, int $status = 200): void {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}