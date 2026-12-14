<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Auth;
use App\Models\CategoriaModel;
use App\Models\PublicacionModel;

class PublicacionController
{
    public function crear(): void
    {
        Auth::requireLogin();
        $categorias = CategoriaModel::listarActivas();
        require __DIR__ . '/../Views/publicaciones/crear.php';
    }

    public function detalle(string $id): void
    {
        $publicacion = $id !== '' ? PublicacionModel::obtenerPorId($id) : null;
        $categorias = CategoriaModel::listarActivas();
        $categoriaNombre = $publicacion['categoriaId'] ?? '';
        foreach ($categorias as $c) {
            if ($publicacion && $c['id'] === $publicacion['categoriaId']) {
                $categoriaNombre = $c['nombre'];
                break;
            }
        }
        require __DIR__ . '/../Views/publicaciones/detalle.php';
    }
}
