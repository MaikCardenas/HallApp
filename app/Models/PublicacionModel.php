<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class PublicacionModel
{
    public static function listar(string $texto = '', string $categoriaId = '', string $tipo = ''): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $sql = 'SELECT p.id, p.titulo, p.descripcion, p.tipo, p.categoria_id AS "categoriaId", p.ubicacion, p.estado, p.fecha_creacion AS "fechaCreacion", i.ruta_o_url AS "imagenUrl"
                    FROM publicaciones p
                    LEFT JOIN imagenes_publicacion i ON i.publicacion_id = p.id AND i.es_principal = TRUE
                    WHERE 1=1';
            $params = [];

            if ($categoriaId !== '') {
                $sql .= ' AND p.categoria_id = :cat';
                $params[':cat'] = $categoriaId;
            }
            if ($tipo !== '') {
                $sql .= ' AND p.tipo = :tipo';
                $params[':tipo'] = $tipo;
            }
            if ($texto !== '') {
                $sql .= ' AND (p.titulo ILIKE :q OR p.descripcion ILIKE :q OR COALESCE(p.ubicacion, \'\') ILIKE :q)';
                $params[':q'] = '%' . $texto . '%';
            }

            $sql .= ' ORDER BY p.fecha_creacion DESC LIMIT 100';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }

        $publicaciones = Database::read('publicaciones.json');
        return array_values(array_filter($publicaciones, function (array $p) use ($texto, $categoriaId, $tipo): bool {
            if ($categoriaId !== '' && ($p['categoriaId'] ?? '') !== $categoriaId) {
                return false;
            }
            if ($tipo !== '' && ($p['tipo'] ?? '') !== $tipo) {
                return false;
            }
            if ($texto !== '') {
                $needle = strtolower($texto);
                $haystack = strtolower(
                    ($p['titulo'] ?? '') . ' ' . ($p['descripcion'] ?? '') . ' ' . ($p['ubicacion'] ?? ''),
                    'UTF-8'
                );
                if (!str_contains($haystack, $needle)) {
                    return false;
                }
            }
            return true;
        }));
    }

    public static function crear(array $data, ?string $imagenUrl, ?string $mime = null, ?int $sizeBytes = null): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare(
                'INSERT INTO publicaciones (usuario_id, categoria_id, titulo, descripcion, tipo, ubicacion)
                 VALUES (:uid, :cat, :titulo, :desc, :tipo, :ubicacion)
                 RETURNING id, titulo, descripcion, tipo, categoria_id AS "categoriaId", ubicacion, estado, fecha_creacion AS "fechaCreacion"'
            );
            $stmt->execute([
                ':uid' => $data['usuarioId'] ?? null,
                ':cat' => $data['categoriaId'],
                ':titulo' => $data['titulo'],
                ':desc' => $data['descripcion'],
                ':tipo' => $data['tipo'],
                ':ubicacion' => $data['ubicacion'] !== '' ? $data['ubicacion'] : null,
            ]);
            $nueva = $stmt->fetch();

            if ($imagenUrl !== null && $nueva) {
                $imgStmt = $pdo->prepare(
                    'INSERT INTO imagenes_publicacion (publicacion_id, archivo_nombre, ruta_o_url, tipo_mime, tamano_bytes, es_principal)
                     VALUES (:pub_id, :nombre, :ruta, :mime, :bytes, TRUE)'
                );
                $imgStmt->execute([
                    ':pub_id' => $nueva['id'],
                    ':nombre' => basename($imagenUrl),
                    ':ruta' => $imagenUrl,
                    ':mime' => $mime ?? 'image/jpeg',
                    ':bytes' => $sizeBytes ?? 1,
                ]);
                $nueva['imagenUrl'] = $imagenUrl;
            } else {
                $nueva['imagenUrl'] = null;
            }
            return $nueva;
        }

        $publicaciones = Database::read('publicaciones.json');
        $nueva = [
            'id' => 'pub-' . time() . '-' . random_int(100, 999),
            'titulo' => $data['titulo'],
            'descripcion' => $data['descripcion'],
            'tipo' => $data['tipo'],
            'categoriaId' => $data['categoriaId'],
            'ubicacion' => $data['ubicacion'] !== '' ? $data['ubicacion'] : null,
            'imagenUrl' => $imagenUrl,
            'estado' => 'activa',
            'fechaCreacion' => date('c'),
        ];
        array_unshift($publicaciones, $nueva);
        Database::write('publicaciones.json', $publicaciones);

        return $nueva;
    }

    public static function obtenerPorId(string $id): ?array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare(
                'SELECT p.id, p.titulo, p.descripcion, p.tipo, p.categoria_id AS "categoriaId", p.ubicacion, p.estado, p.fecha_creacion AS "fechaCreacion", i.ruta_o_url AS "imagenUrl"
                 FROM publicaciones p
                 LEFT JOIN imagenes_publicacion i ON i.publicacion_id = p.id AND i.es_principal = TRUE
                 WHERE p.id = :id
                 LIMIT 1'
            );
            $stmt->execute([':id' => $id]);
            $row = $stmt->fetch();
            return $row ?: null;
        }

        foreach (Database::read('publicaciones.json') as $p) {
            if (($p['id'] ?? '') === $id) {
                return $p;
            }
        }
        return null;
    }

    public static function marcarReclamada(string $publicacionId): void
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare('UPDATE publicaciones SET estado = \'reclamada\' WHERE id = :id');
            $stmt->execute([':id' => $publicacionId]);
            return;
        }

        $publicaciones = Database::read('publicaciones.json');
        foreach ($publicaciones as &$p) {
            if (($p['id'] ?? '') === $publicacionId) {
                $p['estado'] = 'reclamada';
                break;
            }
        }
        Database::write('publicaciones.json', $publicaciones);
    }
}
