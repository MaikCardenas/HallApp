<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CategoriaModel;
use App\Models\PublicacionModel;
use App\Models\ReclamacionModel;

class HomeController
{
    public function index(): void
    {
        $categorias = CategoriaModel::listarActivas();
        $publicaciones = PublicacionModel::listar();
        $ciudades = PublicacionModel::listarCiudadesActivas();
        $reclamaciones = ReclamacionModel::listarConTitulo();

        $totalPubs = count($publicaciones);
        $totalEncontrados = count(array_filter($publicaciones, fn(array $p): bool => ($p['tipo'] ?? '') === 'encontrado'));
        $totalReclamaciones = count($reclamaciones);

        require __DIR__ . '/../Views/home/index.php';
    }
}
