<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class UsuarioModel
{
    public static function buscarPorCorreo(string $correo): ?array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return null;
        }
        $stmt = $pdo->prepare(
            'SELECT u.id, u.nombre_completo, u.correo, u.telefono, u.password_hash, u.activo,
                    r.codigo AS rol_codigo, r.nombre AS rol_nombre
             FROM usuarios u
             JOIN roles r ON r.id = u.rol_id
             WHERE LOWER(u.correo) = LOWER(:correo)
             LIMIT 1'
        );
        $stmt->execute([':correo' => trim($correo)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function registrar(string $nombre, string $correo, string $telefono, string $password): array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            throw new \RuntimeException('Base de datos PostgreSQL no conectada.');
        }

        if (self::buscarPorCorreo($correo) !== null) {
            throw new \InvalidArgumentException('Ya existe una cuenta registrada con ese correo.');
        }

        $rolStmt = $pdo->prepare("SELECT id, codigo, nombre FROM roles WHERE codigo = 'persona_publicadora' LIMIT 1");
        $rolStmt->execute();
        $rol = $rolStmt->fetch();
        if (!$rol) {
            throw new \RuntimeException('Rol persona_publicadora no encontrado en la base de datos.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (rol_id, nombre_completo, correo, telefono, password_hash)
             VALUES (:rol_id, :nombre, :correo, :telefono, :hash)
             RETURNING id, nombre_completo, correo, telefono'
        );
        $stmt->execute([
            ':rol_id' => $rol['id'],
            ':nombre' => trim($nombre),
            ':correo' => strtolower(trim($correo)),
            ':telefono' => trim($telefono) !== '' ? trim($telefono) : null,
            ':hash' => $hash,
        ]);

        $user = $stmt->fetch();
        $user['rol_codigo'] = $rol['codigo'];
        $user['rol_nombre'] = $rol['nombre'];
        return $user;
    }

    public static function misPublicaciones(string $usuarioId): array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return [];
        }
        $stmt = $pdo->prepare(
            'SELECT p.id, p.titulo, p.tipo, p.estado, p.ubicacion, p.fecha_creacion AS "fechaCreacion",
                    c.nombre AS "categoriaNombre", i.ruta_o_url AS "imagenUrl"
             FROM publicaciones p
             JOIN categorias c ON c.id = p.categoria_id
             LEFT JOIN imagenes_publicacion i ON i.publicacion_id = p.id AND i.es_principal = TRUE
             WHERE p.usuario_id = :uid
             ORDER BY p.fecha_creacion DESC'
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll();
    }

    public static function misReclamaciones(string $usuarioId): array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return [];
        }
        $stmt = $pdo->prepare(
            'SELECT r.id, r.estado, r.mensaje, r.observacion_revision AS "observacionRevision",
                    r.fecha_creacion AS "fechaCreacion", r.fecha_revision AS "fechaRevision",
                    p.id AS "publicacionId", p.titulo AS "publicacionTitulo"
             FROM reclamaciones r
             JOIN publicaciones p ON p.id = r.publicacion_id
             WHERE r.solicitante_usuario_id = :uid
             ORDER BY r.fecha_creacion DESC'
        );
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetchAll();
    }
}
