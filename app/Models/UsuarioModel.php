<?php
declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

class UsuarioModel
{
    public static function normalizarYValidarNombre(string $nombre): string
    {
        $limpio = preg_replace('/\s+/', ' ', trim($nombre)) ?? '';
        if (!preg_match('/^[A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]+$/u', $limpio)) {
            throw new \InvalidArgumentException('El nombre solo debe contener letras y espacios (sin números ni símbolos).');
        }
        $palabras = explode(' ', $limpio);
        if (count($palabras) < 2) {
            throw new \InvalidArgumentException('Ingresa al menos tu primer nombre y primer apellido.');
        }
        foreach ($palabras as $p) {
            if (strlen($p) < 2) {
                throw new \InvalidArgumentException('Cada nombre y apellido debe tener al menos 2 letras.');
            }
        }
        // Title Case respetando tildes y ñ
        $title = preg_replace_callback('/\S+/u', function (array $m): string {
            $w = $m[0];
            $first = strtoupper(substr($w, 0, 1));
            $rest = strtolower(substr($w, 1));
            if (function_exists('mb_strtoupper') && function_exists('mb_strtolower')) {
                $first = mb_strtoupper(mb_substr($w, 0, 1, 'UTF-8'), 'UTF-8');
                $rest = mb_strtolower(mb_substr($w, 1, null, 'UTF-8'), 'UTF-8');
            }
            return $first . $rest;
        }, $limpio);

        return $title ?? $limpio;
    }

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

        $nombreNormalizado = self::normalizarYValidarNombre($nombre);
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (rol_id, nombre_completo, correo, telefono, password_hash)
             VALUES (:rol_id, :nombre, :correo, :telefono, :hash)
             RETURNING id, nombre_completo, correo, telefono'
        );
        $stmt->execute([
            ':rol_id' => $rol['id'],
            ':nombre' => $nombreNormalizado,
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
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['mensajes'] = ReclamacionModel::listarMensajes((string)$r['id']);
        }
        return $rows;
    }

    public static function reclamacionesRecibidas(string $usuarioId): array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return [];
        }
        $stmt = $pdo->prepare(
            'SELECT r.id, r.estado, r.mensaje, r.observacion_revision AS "observacionRevision",
                    r.solicitante_usuario_id AS "solicitanteUsuarioId",
                    r.solicitante_nombre AS "solicitanteNombre", r.solicitante_contacto AS "solicitanteContacto",
                    r.fecha_creacion AS "fechaCreacion", r.fecha_revision AS "fechaRevision",
                    p.id AS "publicacionId", p.titulo AS "publicacionTitulo", p.tipo AS "publicacionTipo"
             FROM reclamaciones r
             JOIN publicaciones p ON p.id = r.publicacion_id
             WHERE p.usuario_id = :uid
             ORDER BY r.fecha_creacion DESC'
        );
        $stmt->execute([':uid' => $usuarioId]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['mensajes'] = ReclamacionModel::listarMensajes((string)$r['id']);
        }
        return $rows;
    }

    public static function contarPendientesRecibidas(string $usuarioId): int
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return 0;
        }
        $stmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM reclamaciones r
             JOIN publicaciones p ON p.id = r.publicacion_id
             WHERE p.usuario_id = :uid AND r.estado IN (\'pendiente\', \'en_revision\')'
        );
        $stmt->execute([':uid' => $usuarioId]);
        return (int)$stmt->fetchColumn();
    }

    public static function actualizarPerfil(string $usuarioId, string $nombre, string $telefono): ?array
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            return null;
        }
        $nombreNormalizado = self::normalizarYValidarNombre($nombre);
        $stmt = $pdo->prepare(
            'UPDATE usuarios
             SET nombre_completo = :nombre,
                 telefono = :telefono
             WHERE id = :id
             RETURNING id, rol_id, nombre_completo, correo, telefono'
        );
        $stmt->execute([
            ':nombre' => $nombreNormalizado,
            ':telefono' => trim($telefono) !== '' ? trim($telefono) : null,
            ':id' => $usuarioId,
        ]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $rolStmt = $pdo->prepare('SELECT codigo, nombre FROM roles WHERE id = :id LIMIT 1');
        $rolStmt->execute([':id' => $row['rol_id']]);
        $rol = $rolStmt->fetch();
        $row['rol_codigo'] = $rol['codigo'] ?? 'persona_publicadora';
        $row['rol_nombre'] = $rol['nombre'] ?? 'Persona Publicadora';
        return $row;
    }

    public static function cambiarPassword(string $usuarioId, string $passwordActual, string $passwordNueva): void
    {
        $pdo = Database::pdo();
        if ($pdo === null) {
            throw new \RuntimeException('Base de datos no conectada.');
        }
        if (strlen($passwordNueva) < 6) {
            throw new \InvalidArgumentException('La nueva contraseña debe tener al menos 6 caracteres.');
        }
        $stmt = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $usuarioId]);
        $hashActual = (string)$stmt->fetchColumn();

        if ($hashActual === '' || !password_verify($passwordActual, $hashActual)) {
            throw new \InvalidArgumentException('La contraseña actual no es correcta.');
        }
        if ($passwordActual === $passwordNueva) {
            throw new \InvalidArgumentException('La nueva contraseña debe ser diferente a la actual.');
        }

        $nuevoHash = password_hash($passwordNueva, PASSWORD_DEFAULT);
        $upd = $pdo->prepare('UPDATE usuarios SET password_hash = :hash WHERE id = :id');
        $upd->execute([':hash' => $nuevoHash, ':id' => $usuarioId]);
    }
}
