<?php
namespace App\Auth;

use PDO;

final class Auth {
    public function __construct(private PDO $db) {}

    /** Login con usuario + contraseña (hash bcrypt/argon2 en COL_PASSWORD) */
    public function iniciarSesion(string $usuario, string $contrasena): array {
        $u = $this->buscarUsuarioPorUsuario($usuario);
        if (!$u) throw new \RuntimeException('Credenciales inválidas.');

        $hashDB = (string)$u['contrasena'];
        $ok = false;

        // 1) password_hash (bcrypt/argon2)
        if ($this->esPasswordHash($hashDB) && password_verify($contrasena, $hashDB)) {
            $ok = true;
            if (password_needs_rehash($hashDB, PASSWORD_DEFAULT)) {
                $this->actualizarPasswordHash((int)$u['id'], $contrasena);
            }
        }

        // 2) Transición MD5/SHA1 si alguna vez tuviste contraseñas antiguas (opcional)
        if (!$ok && $this->esMD5($hashDB)  && hash_equals($hashDB, md5($contrasena)))  { $ok = true; $this->actualizarPasswordHash((int)$u['id'], $contrasena); }
        if (!$ok && $this->esSHA1($hashDB) && hash_equals($hashDB, sha1($contrasena))) { $ok = true; $this->actualizarPasswordHash((int)$u['id'], $contrasena); }

        if (!$ok) throw new \RuntimeException('Credenciales inválidas.');

        // Cargar roles/permisos si existen (si no, devuelve arrays vacíos)
        $roles = $this->rolesDeUsuario((int)$u['id']);
        $perms = $this->permisosDeUsuario((int)$u['id']);

        session_regenerate_id(true);
        $_SESSION['uid']         = (int)$u['id'];
        $_SESSION['usuario']     = $u['usuario'];
        $_SESSION['nombre']      = $u['nombre'];
        $_SESSION['correo']      = $u['correo'];
        $_SESSION['roles']       = $roles;
        $_SESSION['permisos']    = $perms;
        $_SESSION['logueado_en'] = time();

        return [
            'id'       => (int)$u['id'],
            'usuario'  => $u['usuario'],
            'nombre'   => $u['nombre'],
            'correo'   => $u['correo'],
            'roles'    => $roles,
            'permisos' => $perms,
        ];
    }

    public function cerrarSesion(): void {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public function usuarioActual(): ?array {
        // Compatibilidad con varias formas de almacenar la sesión:
        // - App/Auth::iniciarSesion() usa keys individuales: uid, usuario, nombre, correo, roles, permisos
        // - PHP/Api/Auth/login.php guarda un array en $_SESSION['user'] (id, usuario, nombre, correo, roles)
        if (isset($_SESSION['uid'])) {
            return [
                'id'       => (int)$_SESSION['uid'],
                'usuario'  => $_SESSION['usuario'] ?? null,
                'nombre'   => $_SESSION['nombre'] ?? null,
                'correo'   => $_SESSION['correo'] ?? null,
                'roles'    => $_SESSION['roles'] ?? [],
                'permisos' => $_SESSION['permisos'] ?? [],
            ];
        }

        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $u = $_SESSION['user'];
            return [
                'id'       => isset($u['id']) ? (int)$u['id'] : null,
                'usuario'  => $u['usuario'] ?? ($u['user'] ?? null),
                'nombre'   => $u['nombre'] ?? null,
                'correo'   => $u['correo'] ?? null,
                'roles'    => $u['roles'] ?? [],
                'permisos' => $u['permisos'] ?? [],
            ];
        }

        // Soporte histórico: some code may set $_SESSION['usuario'] as an array
        if (isset($_SESSION['usuario']) && is_array($_SESSION['usuario'])) {
            $u = $_SESSION['usuario'];
            return [
                'id'       => isset($u['id']) ? (int)$u['id'] : null,
                'usuario'  => $u['usuario'] ?? null,
                'nombre'   => $u['nombre'] ?? null,
                'correo'   => $u['correo'] ?? null,
                'roles'    => $u['roles'] ?? [],
                'permisos' => $u['permisos'] ?? [],
            ];
        }

        return null;
    }

    /**
     * Backwards-compatible alias used in some legacy code: user() -> usuarioActual()
     * Returns the same shape as usuarioActual() or null when not logged in.
     */
    public function user(): ?array {
        return $this->usuarioActual();
    }

    public function requiereLogin(): void {
        if (!$this->usuarioActual()) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error'=>'No autenticado'], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    public function tieneRol(string $slugRol): bool {
        $u = $this->usuarioActual();
        return $u && in_array($slugRol, $u['roles'], true);
    }

    public function tienePermiso(string $slugPermiso): bool {
        $u = $this->usuarioActual();
        return $u && in_array($slugPermiso, $u['permisos'], true);
    }

    public function requierePermiso(string $slugPermiso): void {
        $this->requiereLogin();
        if (!$this->tienePermiso($slugPermiso)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error'=>'Prohibido: falta permiso '.$slugPermiso], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    // ======= privados (usan mapeo) =======
    private function buscarUsuarioPorUsuario(string $usuario): ?array {
    // Usamos nombres de columna directos para compatibilidad con el dump SQL
    $sql = "SELECT id, usuario, nombre, correo, contra
        FROM usuarios
        WHERE usuario = ?
        LIMIT 1";
        $stm = $this->db->prepare($sql);
        $stm->execute([$usuario]);
        $r = $stm->fetch(PDO::FETCH_ASSOC);
        return $r ?: null;
    }

    private function actualizarPasswordHash(int $id, string $plain): void {
        $hash = password_hash($plain, PASSWORD_DEFAULT);
    $sql = "UPDATE usuarios
        SET contra = :p, actualizado_el = NOW()
        WHERE id = :id";
        $stm = $this->db->prepare($sql);
        $stm->execute([':p'=>$hash, ':id'=>$id]);
    }

    private function esPasswordHash(string $v): bool { return (bool)(preg_match('/^\$2y\$/',$v) || preg_match('/^\$argon2(i|id)\$/',$v)); }
    private function esMD5(string $v): bool { return (bool)preg_match('/^[a-f0-9]{32}$/i',$v); }
    private function esSHA1(string $v): bool { return (bool)preg_match('/^[a-f0-9]{40}$/i',$v); }

    private function rolesDeUsuario(int $idUsuario): array {
        try {
            $sql = "SELECT r.slug
                    FROM usuarios_roles ur
                    JOIN roles r ON r.id = ur.id_rol
                    WHERE ur.id_usuario = ?";
            $stm = $this->db->prepare($sql);
            $stm->execute([$idUsuario]);
            return array_column($stm->fetchAll(PDO::FETCH_ASSOC), 'slug');
        } catch (\Throwable $e) { return []; }
    }

    private function permisosDeUsuario(int $idUsuario): array {
        try {
            $sqlRoles = "SELECT DISTINCT p.slug
                         FROM usuarios_roles ur
                         JOIN roles_permisos rp ON rp.id_rol = ur.id_rol
                         JOIN permisos p ON p.id = rp.id_permiso
                         WHERE ur.id_usuario = ?";
            $stm = $this->db->prepare($sqlRoles);
            $stm->execute([$idUsuario]);
            $porRol = array_column($stm->fetchAll(PDO::FETCH_ASSOC), 'slug');

            $sqlDir  = "SELECT p.slug
                        FROM usuarios_permisos up
                        JOIN permisos p ON p.id = up.id_permiso
                        WHERE up.id_usuario = ?";
            $stm2 = $this->db->prepare($sqlDir);
            $stm2->execute([$idUsuario]);
            $directos = array_column($stm2->fetchAll(PDO::FETCH_ASSOC), 'slug');

            return array_values(array_unique(array_merge($porRol, $directos)));
        } catch (\Throwable $e) { return []; }
    }
}
