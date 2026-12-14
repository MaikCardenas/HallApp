<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Auth;
use App\Models\UsuarioModel;

class AuthController
{
    public function login(): void
    {
        if (Auth::user() !== null) {
            header('Location: ?page=perfil');
            exit;
        }

        $error = null;
        $info = ($_GET['msg'] ?? '') === 'auth'
            ? 'Inicia sesión o regístrate para reportar un objeto perdido o encontrado.'
            : null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $correo = trim((string)($_POST['correo'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            $user = UsuarioModel::buscarPorCorreo($correo);
            if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
                $error = 'Correo o contraseña incorrectos.';
            } elseif (!$user['activo']) {
                $error = 'Tu cuenta está desactivada.';
            } else {
                Auth::login($user);
                header('Location: ?page=perfil');
                exit;
            }
        }

        require __DIR__ . '/../Views/auth/login.php';
    }

    public function registro(): void
    {
        if (Auth::user() !== null) {
            header('Location: ?page=perfil');
            exit;
        }

        $error = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $nombre = trim((string)($_POST['nombre'] ?? ''));
            $correo = trim((string)($_POST['correo'] ?? ''));
            $telefono = trim((string)($_POST['telefono'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if (strlen($nombre) < 3) {
                $error = 'Ingresa tu nombre completo (mínimo 3 caracteres).';
            } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                $error = 'Ingresa un correo electrónico válido.';
            } elseif (strlen($password) < 6) {
                $error = 'La contraseña debe tener al menos 6 caracteres.';
            } else {
                try {
                    $user = UsuarioModel::registrar($nombre, $correo, $telefono, $password);
                    Auth::login($user);
                    header('Location: ?page=perfil');
                    exit;
                } catch (\Throwable $e) {
                    $error = $e->getMessage();
                }
            }
        }

        require __DIR__ . '/../Views/auth/registro.php';
    }

    public function perfil(): void
    {
        $usuario = Auth::requireLogin();
        $misPublicaciones = UsuarioModel::misPublicaciones($usuario['id']);
        $misReclamaciones = UsuarioModel::misReclamaciones($usuario['id']);
        require __DIR__ . '/../Views/auth/perfil.php';
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: ?page=inicio');
        exit;
    }
}
