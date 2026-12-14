<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class RolModel
{
    public static function listarActivos(): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->query('SELECT id, codigo, nombre, descripcion FROM roles WHERE activo = TRUE ORDER BY id ASC');
            return $stmt->fetchAll();
        }

        return [
            ['codigo' => 'persona_consultora', 'nombre' => 'Persona Consultora', 'descripcion' => 'Consulta el listado, detalle, búsqueda y filtros por categoría.'],
            ['codigo' => 'persona_publicadora', 'nombre' => 'Persona Publicadora', 'descripcion' => 'Registra publicaciones de objetos perdidos/encontrados y asocia imágenes.'],
            ['codigo' => 'persona_reclamante', 'nombre' => 'Persona Reclamante', 'descripcion' => 'Presenta reclamaciones vinculadas a una publicación existente.'],
            ['codigo' => 'responsable_revision', 'nombre' => 'Responsable de Revisión', 'descripcion' => 'Consulta, revisa, aprueba o rechaza reclamaciones recibidas.'],
        ];
    }
}
