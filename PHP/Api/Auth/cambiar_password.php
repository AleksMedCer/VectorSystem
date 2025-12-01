<?php
// Proxy to the Usuarios cambiar_password implementation so frontend can call /api/auth/cambiar_password.php
// This keeps backward compatibility with existing frontend routes.
require __DIR__ . '/../../app/bootstrap.php';
require __DIR__ . '/../Usuarios/cambiar_password.php';
