<?php
header('Content-Type: application/json; charset=utf-8');

// Inicializar sesión como lo hace _session.php
session_name('VSSESSID');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../../_session.php';

$debug_info = [
    'session_id' => session_id(),
    'session_status' => session_status(),
    'session_data' => $_SESSION,
    'cookies' => $_COOKIE,
    'current_user' => current_user(),
    'current_user_id' => current_user_id(),
    'current_roles' => current_roles()
];

echo json_encode($debug_info, JSON_PRETTY_PRINT);