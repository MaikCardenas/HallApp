<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\RolModel;

class InfoController
{
    public function comoFunciona(): void
    {
        $roles = RolModel::listarActivos();
        require __DIR__ . '/../Views/info/como_funciona.php';
    }
}
