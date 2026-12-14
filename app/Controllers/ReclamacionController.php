<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\ReclamacionModel;

class ReclamacionController
{
    public function index(): void
    {
        $reclamaciones = ReclamacionModel::listarConTitulo();
        require __DIR__ . '/../Views/reclamaciones/index.php';
    }
}
