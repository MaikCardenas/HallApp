<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class ReclamacionModel
{
    public static function listarParaUsuario(string $usuarioId, string $rolCodigo): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            if ($rolCodigo === 'responsable_revision') {
                return self::listarConTitulo();
            }
            $stmt = $pdo->prepare(
                'SELECT r.id, r.publicacion_id AS "publicacionId", p.titulo AS "publicacionTitulo",
                        r.solicitante_nombre AS "solicitanteNombre", r.solicitante_contacto AS "solicitanteContacto",
                        r.mensaje, r.estado, r.observacion_revision AS "observacionRevision",
                        r.fecha_creacion AS "fechaCreacion", r.fecha_revision AS "fechaRevision",
                        COALESCE(rev.nombre_completo, \'Sin asignar\') AS "revisorNombre"
                 FROM reclamaciones r
                 JOIN publicaciones p ON p.id = r.publicacion_id
                 LEFT JOIN usuarios rev ON rev.id = r.revisado_por_id
                 WHERE p.usuario_id = :uid OR r.solicitante_usuario_id = :uid
                 ORDER BY r.fecha_creacion DESC'
            );
            $stmt->execute([':uid' => $usuarioId]);
            return $stmt->fetchAll();
        }
        return self::listarConTitulo();
    }

    public static function puedeGestionar(string $recId, string $usuarioId, string $rolCodigo): bool
    {
        if ($rolCodigo === 'responsable_revision') {
            return true;
        }
        $pdo = Database::pdo();
        if ($pdo === null) {
            return true;
        }
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM reclamaciones r
             JOIN publicaciones p ON p.id = r.publicacion_id
             WHERE r.id = :rec_id AND p.usuario_id = :uid
             LIMIT 1'
        );
        $stmt->execute([':rec_id' => $recId, ':uid' => $usuarioId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function puedeParticiparEnChat(string $recId, string $usuarioId, string $rolCodigo): bool
    {
        if ($rolCodigo === 'responsable_revision') {
            return true;
        }
        $pdo = Database::pdo();
        if ($pdo === null) {
            return true;
        }
        $stmt = $pdo->prepare(
            'SELECT 1
             FROM reclamaciones r
             JOIN publicaciones p ON p.id = r.publicacion_id
             WHERE r.id = :rec_id
               AND (p.usuario_id = :uid OR r.solicitante_usuario_id = :uid)
             LIMIT 1'
        );
        $stmt->execute([':rec_id' => $recId, ':uid' => $usuarioId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function listarMensajes(string $recId): array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return [];
        }
        $stmt = $pdo->prepare(
            'SELECT id, reclamacion_id AS "reclamacionId", emisor_id AS "emisorId",
                    emisor_nombre AS "emisorNombre", mensaje, fecha_envio AS "fechaEnvio"
             FROM mensajes_reclamacion
             WHERE reclamacion_id = :rec_id
             ORDER BY fecha_envio ASC'
        );
        $stmt->execute([':rec_id' => $recId]);
        return $stmt->fetchAll();
    }

    public static function agregarMensaje(string $recId, string $emisorId, string $emisorNombre, string $mensaje): array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            throw new \RuntimeException('Base de datos no conectada.');
        }
        $stmt = $pdo->prepare(
            'INSERT INTO mensajes_reclamacion (reclamacion_id, emisor_id, emisor_nombre, mensaje)
             VALUES (:rec_id, :emisor_id, :emisor_nombre, :mensaje)
             RETURNING id, reclamacion_id AS "reclamacionId", emisor_id AS "emisorId",
                       emisor_nombre AS "emisorNombre", mensaje, fecha_envio AS "fechaEnvio"'
        );
        $stmt->execute([
            ':rec_id' => $recId,
            ':emisor_id' => $emisorId,
            ':emisor_nombre' => $emisorNombre,
            ':mensaje' => trim($mensaje),
        ]);
        return $stmt->fetch();
    }

    public static function listarConTitulo(): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->query(
                'SELECT r.id, r.publicacion_id AS "publicacionId", p.titulo AS "publicacionTitulo",
                        r.solicitante_nombre AS "solicitanteNombre", r.solicitante_contacto AS "solicitanteContacto",
                        r.mensaje, r.estado, r.observacion_revision AS "observacionRevision",
                        r.fecha_creacion AS "fechaCreacion", r.fecha_revision AS "fechaRevision",
                        COALESCE(rev.nombre_completo, \'Sin asignar\') AS "revisorNombre"
                 FROM reclamaciones r
                 JOIN publicaciones p ON p.id = r.publicacion_id
                 LEFT JOIN usuarios rev ON rev.id = r.revisado_por_id
                 ORDER BY r.fecha_creacion DESC'
            );
            return $stmt->fetchAll();
        }

        $reclamaciones = Database::read('reclamaciones.json');
        $publicaciones = Database::read('publicaciones.json');
        $pubMap = [];
        foreach ($publicaciones as $p) {
            $pubMap[$p['id']] = $p['titulo'] ?? $p['id'];
        }
        foreach ($reclamaciones as &$r) {
            $r['publicacionTitulo'] = $pubMap[$r['publicacionId']] ?? 'Publicación';
        }
        return $reclamaciones;
    }

    public static function crear(string $publicacionId, string $nombre, string $contacto, string $mensaje, ?string $usuarioId = null): array
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare(
                'INSERT INTO reclamaciones (publicacion_id, solicitante_usuario_id, solicitante_nombre, solicitante_contacto, mensaje)
                 VALUES (:pub_id, :uid, :nombre, :contacto, :mensaje)
                 RETURNING id, publicacion_id AS "publicacionId", solicitante_nombre AS "solicitanteNombre",
                           solicitante_contacto AS "solicitanteContacto", mensaje, estado, fecha_creacion AS "fechaCreacion"'
            );
            $stmt->execute([
                ':pub_id' => $publicacionId,
                ':uid' => $usuarioId,
                ':nombre' => $nombre,
                ':contacto' => $contacto,
                ':mensaje' => $mensaje,
            ]);
            return $stmt->fetch();
        }

        $reclamaciones = Database::read('reclamaciones.json');
        $nueva = [
            'id' => 'rec-' . time() . '-' . random_int(100, 999),
            'publicacionId' => $publicacionId,
            'solicitanteNombre' => $nombre,
            'solicitanteContacto' => $contacto,
            'mensaje' => $mensaje,
            'estado' => 'pendiente',
            'fechaCreacion' => date('c'),
        ];
        array_unshift($reclamaciones, $nueva);
        Database::write('reclamaciones.json', $reclamaciones);

        return $nueva;
    }

    public static function actualizarEstado(string $recId, string $estado, ?string $revisorId = null, ?string $observacion = null): ?string
    {
        $pdo = Database::pdo();
        if ($pdo !== null) {
            $stmt = $pdo->prepare(
                'UPDATE reclamaciones
                 SET estado = :estado,
                     revisado_por_id = :revisor_id,
                     observacion_revision = :obs,
                     fecha_revision = NOW()
                 WHERE id = :id
                 RETURNING publicacion_id'
            );
            $stmt->execute([
                ':estado' => $estado,
                ':revisor_id' => $revisorId,
                ':obs' => ($observacion !== null && $observacion !== '') ? $observacion : null,
                ':id' => $recId,
            ]);
            $row = $stmt->fetch();
            // El trigger fn_marcar_publicacion_reclamada actualiza publicaciones automáticamente
            return $row ? (string)$row['publicacion_id'] : null;
        }

        $reclamaciones = Database::read('reclamaciones.json');
        $pubId = null;
        foreach ($reclamaciones as &$r) {
            if (($r['id'] ?? '') === $recId) {
                $r['estado'] = $estado;
                $r['observacionRevision'] = $observacion;
                $pubId = $r['publicacionId'] ?? null;
                break;
            }
        }
        Database::write('reclamaciones.json', $reclamaciones);

        if ($estado === 'aprobada' && $pubId !== null) {
            PublicacionModel::marcarReclamada($pubId);
        }
        return $pubId;
    }
}
