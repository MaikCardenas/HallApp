<?php
declare(strict_types=1);

// Autoloader sencillo para el namespace App\
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = __DIR__ . '/../app/' . $relative . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});

use App\Config\Auth;
use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\HomeController;
use App\Controllers\InfoController;
use App\Controllers\PublicacionController;
use App\Controllers\ReclamacionController;

Auth::start();

$action = $_GET['action'] ?? '';
if ($action !== '') {
    (new ApiController())->handle($_SERVER['REQUEST_METHOD'] ?? 'GET', (string)$action);
}

$page = (string)($_GET['page'] ?? 'inicio');

match ($page) {
    'login'         => (new AuthController())->login(),
    'registro'      => (new AuthController())->registro(),
    'perfil'        => (new AuthController())->perfil(),
    'logout'        => (new AuthController())->logout(),
    'publicar'      => (new PublicacionController())->crear(),
    'editar'        => (new PublicacionController())->editar((string)($_GET['id'] ?? '')),
    'detalle'       => (new PublicacionController())->detalle((string)($_GET['id'] ?? '')),
    'reclamaciones' => (new ReclamacionController())->index(),
    'como-funciona' => (new InfoController())->comoFunciona(),
    default         => (new HomeController())->index(),
};
