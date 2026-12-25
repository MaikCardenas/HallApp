<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class PublicacionModel
{
    public static function listar(string $texto = '', string $categoriaId = '', string $tipo = '', string $ciudad = ''): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $sql = 'SELECT p.id, p.titulo, p.descripcion, p.tipo, p.categoria_id AS "categoriaId", p.ciudad, p.barrio, p.ubicacion, p.estado, p.fecha_creacion AS "fechaCreacion", i.ruta_o_url AS "imagenUrl", COALESCE(u.nombre_completo, \'Usuario HallApp\') AS "publicadorNombre"
                    FROM publicaciones p
                    LEFT JOIN imagenes_publicacion i ON i.publicacion_id = p.id AND i.es_principal = TRUE
                    LEFT JOIN usuarios u ON u.id = p.usuario_id
                    WHERE p.estado = \'activa\'';
            $params = [];

            if ($categoriaId !== '') {
                $sql .= ' AND p.categoria_id = :cat';
                $params[':cat'] = $categoriaId;
            }
            if ($tipo !== '') {
                $sql .= ' AND p.tipo = :tipo';
                $params[':tipo'] = $tipo;
            }
            if ($ciudad !== '') {
                $sql .= ' AND LOWER(TRIM(COALESCE(p.ciudad, \'\'))) = LOWER(TRIM(:ciudad))';
                $params[':ciudad'] = $ciudad;
            }
            if ($texto !== '') {
                $sql .= ' AND (p.titulo ILIKE :q OR p.descripcion ILIKE :q OR COALESCE(p.ciudad, \'\') ILIKE :q OR COALESCE(p.barrio, \'\') ILIKE :q OR COALESCE(p.ubicacion, \'\') ILIKE :q)';
                $params[':q'] = '%' . $texto . '%';
            }

            $sql .= ' ORDER BY p.fecha_creacion DESC LIMIT 100';
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll();
        }

        $publicaciones = Database::read('publicaciones.json');
        return array_values(array_filter($publicaciones, function (array $p) use ($texto, $categoriaId, $tipo, $ciudad): bool {
            if (($p['estado'] ?? 'activa') !== 'activa') {
                return false;
            }
            if ($categoriaId !== '' && ($p['categoriaId'] ?? '') !== $categoriaId) {
                return false;
            }
            if ($tipo !== '' && ($p['tipo'] ?? '') !== $tipo) {
                return false;
            }
            if ($ciudad !== '' && strtolower(trim((string)($p['ciudad'] ?? ''))) !== strtolower(trim($ciudad))) {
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
                'INSERT INTO publicaciones (usuario_id, categoria_id, titulo, descripcion, tipo, ciudad, barrio, ubicacion)
                 VALUES (:uid, :cat, :titulo, :desc, :tipo, :ciudad, :barrio, :ubicacion)
                 RETURNING id, titulo, descripcion, tipo, categoria_id AS "categoriaId", ciudad, barrio, ubicacion, estado, fecha_creacion AS "fechaCreacion"'
            );
            $stmt->execute([
                ':uid' => $data['usuarioId'] ?? null,
                ':cat' => $data['categoriaId'],
                ':titulo' => $data['titulo'],
                ':desc' => $data['descripcion'],
                ':tipo' => $data['tipo'],
                ':ciudad' => ($data['ciudad'] ?? '') !== '' ? $data['ciudad'] : null,
                ':barrio' => ($data['barrio'] ?? '') !== '' ? $data['barrio'] : null,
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

    public static function listarCiudadesActivas(): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->query(
                "SELECT DISTINCT TRIM(ciudad) AS ciudad
                 FROM publicaciones
                 WHERE estado = 'activa' AND ciudad IS NOT NULL AND TRIM(ciudad) <> ''
                 ORDER BY ciudad ASC"
            );
            return $stmt->fetchAll(\PDO::FETCH_COLUMN);
        }
        return [];
    }

    public static function obtenerPorId(string $id): ?array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare(
                'SELECT p.id, p.usuario_id AS "usuarioId", p.titulo, p.descripcion, p.tipo, p.categoria_id AS "categoriaId", p.ciudad, p.barrio, p.ubicacion, p.estado, p.fecha_creacion AS "fechaCreacion", i.ruta_o_url AS "imagenUrl", COALESCE(u.nombre_completo, \'Usuario HallApp\') AS "publicadorNombre"
                 FROM publicaciones p
                 LEFT JOIN imagenes_publicacion i ON i.publicacion_id = p.id AND i.es_principal = TRUE
                 LEFT JOIN usuarios u ON u.id = p.usuario_id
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

    public static function actualizar(string $id, string $usuarioId, array $data, ?array $imgInfo = null): bool
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare(
                'UPDATE publicaciones
                 SET titulo = :titulo,
                     descripcion = :desc,
                     tipo = :tipo,
                     categoria_id = :cat,
                     ciudad = :ciudad,
                     barrio = :barrio,
                     ubicacion = :ubicacion
                 WHERE id = :id AND usuario_id = :uid'
            );
            $stmt->execute([
                ':titulo' => $data['titulo'],
                ':desc' => $data['descripcion'],
                ':tipo' => $data['tipo'],
                ':cat' => $data['categoriaId'],
                ':ciudad' => ($data['ciudad'] ?? '') !== '' ? $data['ciudad'] : null,
                ':barrio' => ($data['barrio'] ?? '') !== '' ? $data['barrio'] : null,
                ':ubicacion' => ($data['ubicacion'] ?? '') !== '' ? $data['ubicacion'] : null,
                ':id' => $id,
                ':uid' => $usuarioId,
            ]);
            if ($stmt->rowCount() === 0) {
                return false;
            }

            if ($imgInfo && !empty($imgInfo['url'])) {
                $pdo->prepare('UPDATE imagenes_publicacion SET es_principal = FALSE WHERE publicacion_id = :pid')
                    ->execute([':pid' => $id]);
                $imgStmt = $pdo->prepare(
                    'INSERT INTO imagenes_publicacion (publicacion_id, archivo_nombre, ruta_o_url, tipo_mime, tamano_bytes, es_principal)
                     VALUES (:pub_id, :nombre, :ruta, :mime, :bytes, TRUE)'
                );
                $imgStmt->execute([
                    ':pub_id' => $id,
                    ':nombre' => basename($imgInfo['url']),
                    ':ruta' => $imgInfo['url'],
                    ':mime' => $imgInfo['mime'] ?? 'image/jpeg',
                    ':bytes' => $imgInfo['bytes'] ?? 1,
                ]);
            }
            return true;
        }
        return false;
    }

    public static function cambiarEstadoPropio(string $id, string $usuarioId, string $estado): bool
    {
        $pdo = Database::pdo();
        if ($pdo === null || !in_array($estado, ['activa', 'reclamada', 'cerrada'], true)) {
            return false;
        }
        $stmt = $pdo->prepare('UPDATE publicaciones SET estado = :estado WHERE id = :id AND usuario_id = :uid');
        $stmt->execute([':estado' => $estado, ':id' => $id, ':uid' => $usuarioId]);
        return $stmt->rowCount() > 0;
    }

    public static function eliminarPropio(string $id, string $usuarioId): bool
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return false;
        }
        $stmt = $pdo->prepare('DELETE FROM publicaciones WHERE id = :id AND usuario_id = :uid');
        $stmt->execute([':id' => $id, ':uid' => $usuarioId]);
        return $stmt->rowCount() > 0;
    }
}
