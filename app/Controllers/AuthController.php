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
        $perfilMsg = null;
        $perfilErr = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $accion = (string)($_POST['accion'] ?? 'actualizar_perfil');
            if ($accion === 'cambiar_password') {
                $actual = (string)($_POST['password_actual'] ?? '');
                $nueva = (string)($_POST['password_nueva'] ?? '');
                $confirmar = (string)($_POST['password_confirmar'] ?? '');
                if ($nueva !== $confirmar) {
                    $perfilErr = 'La nueva contraseña y su confirmación no coinciden.';
                } else {
                    try {
                        UsuarioModel::cambiarPassword($usuario['id'], $actual, $nueva);
                        $perfilMsg = 'Contraseña actualizada correctamente.';
                    } catch (\Throwable $e) {
                        $perfilErr = $e->getMessage();
                    }
                }
            } else {
                $nombre = trim((string)($_POST['nombre'] ?? ''));
                $telefono = trim((string)($_POST['telefono'] ?? ''));
                if (strlen($nombre) < 3 || strlen($nombre) > 120) {
                    $perfilErr = 'El nombre debe tener entre 3 y 120 caracteres.';
                } else {
                    try {
                        $updated = UsuarioModel::actualizarPerfil($usuario['id'], $nombre, $telefono);
                        if ($updated) {
                            Auth::login($updated);
                            $usuario = Auth::user();
                            $perfilMsg = 'Datos de tu perfil actualizados correctamente.';
                        } else {
                            $perfilErr = 'No se pudo actualizar el perfil.';
                        }
                    } catch (\Throwable $e) {
                        $perfilErr = $e->getMessage();
                    }
                }
            }
        }

        $misPublicaciones = UsuarioModel::misPublicaciones($usuario['id']);
        $misReclamaciones = UsuarioModel::misReclamaciones($usuario['id']);
        $reclamacionesRecibidas = UsuarioModel::reclamacionesRecibidas($usuario['id']);
        require __DIR__ . '/../Views/auth/perfil.php';
    }

    public function logout(): void
    {
        Auth::logout();
        header('Location: ?page=inicio');
        exit;
    }
}
