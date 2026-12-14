<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class CategoriaModel
{
    public static function listarActivas(): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->query('SELECT id, nombre, descripcion, orden, activa FROM categorias WHERE activa = TRUE ORDER BY orden ASC');
            return $stmt->fetchAll();
        }

        $all = Database::read('categorias.json');
        return array_values(array_filter($all, fn(array $c): bool => (bool)($c['activa'] ?? true)));
    }

    public static function inferirDesdeTexto(string $texto): string
    {
        $lower = strtolower($texto);
        $reglas = [
            'documentos' => ['cédula', 'cedula', 'carné', 'carne', 'tarjeta', 'pasaporte', 'licencia', 'documento'],
            'electronica' => ['celular', 'teléfono', 'telefono', 'audífono', 'audifono', 'cargador', 'portátil', 'portatil', 'laptop', 'usb'],
            'llaves' => ['llave', 'llavero', 'candado', 'control'],
            'billeteras_bolsos' => ['billetera', 'cartera', 'mochila', 'morral', 'bolso', 'maleta', 'cartuchera'],
            'ropa_accesorios' => ['chaqueta', 'buso', 'gorra', 'gafas', 'lentes', 'reloj', 'termo', 'paraguas'],
        ];

        foreach ($reglas as $catId => $palabras) {
            foreach ($palabras as $p) {
                if (str_contains($lower, $p)) {
                    return $catId;
                }
            }
        }
        return 'otros';
    }
}
