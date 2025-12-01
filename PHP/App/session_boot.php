<?php
declare(strict_types=1);

/**
 * Arranque de sesión unificado. Inclúyelo en TODOS los endpoints PHP del API.
 * Asegura mismos parámetros de cookie/samesite para que el fetch() con credentials: 'include'
 * envíe la cookie de sesión y el endpoint vea $_SESSION.
 */

// Asegura SameSite y path raíz. (Debe llamarse ANTES de session_start)
$cookie = session_get_cookie_params();
session_set_cookie_params([
    'lifetime' => $cookie['lifetime'] ?? 0,
    'path'     => '/',       // raíz del host
    'domain'   => '',        // mismo host
    'secure'   => false,     // en localhost no usamos HTTPS
    'httponly' => true,
    'samesite' => 'Lax',     // permite navegaciones internas
]);

// Inicia sesión una sola vez
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/** Helpers de rol */
function roles_normalizados(): array {
    $r = $_SESSION['roles'] ?? [];
    $r = is_array($r) ? $r : [];
    return array_map(function($x){
        $y = strtolower((string)$x);
        return $y === 'administrador' ? 'admin' : $y;
    }, $r);
}
function es_admin(): bool   { return in_array('admin', roles_normalizados(), true); }
function es_gerente(): bool { return in_array('gerente', roles_normalizados(), true); }
function uid(): ?int        { return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null; }
