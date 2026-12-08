<?php
class Auth {
    public static function attempt(string $email, string $password): bool {
        $stmt = Database::connection()->prepare('SELECT * FROM usuarios WHERE email = :email AND activo = 1');
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();
        if (!$user || !password_verify($password, $user['password'])) return false;
        $_SESSION['user'] = $user;
        session_regenerate_id(true);
        setcookie('dentron_user', $user['email'], time() + 86400 * 7, '/', '', false, true);
        return true;
    }

    public static function check(): bool {
        return isset($_SESSION['user']);
    }

    public static function user(): ?array {
        return $_SESSION['user'] ?? null;
    }

    public static function logout(): void {
        unset($_SESSION['user']);
        setcookie('dentron_user', '', time() - 3600, '/', '', false, true);
        session_destroy();
    }

    public static function hasPermission(string $permission): bool {
        $user = self::user();
        if (!$user) return false;
        if ((int) $user['rol_id'] === 1) return true;
        $stmt = Database::connection()->prepare(
            'SELECT 1 FROM rol_permisos rp
             JOIN permisos p ON p.id = rp.permiso_id
             WHERE rp.rol_id = :rol AND p.codigo = :codigo'
        );
        $stmt->execute(['rol' => $user['rol_id'], 'codigo' => $permission]);
        return (bool) $stmt->fetchColumn();
    }
}
