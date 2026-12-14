<?php
declare(strict_types=1);

namespace App\Config;

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function user(): ?array
    {
        self::start();
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nombre' => $user['nombre_completo'],
            'correo' => $user['correo'],
            'telefono' => $user['telefono'] ?? '',
            'rol_codigo' => $user['rol_codigo'] ?? 'persona_publicadora',
            'rol_nombre' => $user['rol_nombre'] ?? 'Persona Publicadora',
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_destroy();
    }

    public static function requireLogin(): array
    {
        $u = self::user();
        if ($u === null) {
            header('Location: ?page=login&msg=auth');
            exit;
        }
        return $u;
    }
}
