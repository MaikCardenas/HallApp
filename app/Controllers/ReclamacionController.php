<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Auth;

class ReclamacionController
{
    public function index(): void
    {
        Auth::requireLogin();
        header('Location: ?page=perfil#bandeja');
        exit;
    }
}
