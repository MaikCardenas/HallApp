<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Auth;
use App\Config\Database;
use App\Models\CategoriaModel;
use App\Models\PublicacionModel;
use App\Models\ReclamacionModel;

class ApiController
{
    public function handle(string $method, string $action): never
    {
        if ($method === 'GET' && $action === 'listar') {
            $texto = trim((string)($_GET['texto'] ?? ''));
            $cat = trim((string)($_GET['categoriaId'] ?? ''));
            $tipo = trim((string)($_GET['tipo'] ?? ''));
            $ciudad = trim((string)($_GET['ciudad'] ?? ''));

            $this->json([
                'ok' => true,
                'categorias' => CategoriaModel::listarActivas(),
                'publicaciones' => PublicacionModel::listar($texto, $cat, $tipo, $ciudad),
            ]);
        }

        if ($method === 'GET' && $action === 'reclamaciones') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Inicia sesión para ver tus mensajes.'], 401);
            }
            $this->json([
                'ok' => true,
                'reclamaciones' => ReclamacionModel::listarParaUsuario($user['id'], $user['rol_codigo'] ?? ''),
            ]);
        }

        if ($method === 'POST' && $action === 'sugerir_ia') {
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $titulo = trim((string)($input['titulo'] ?? ''));
            $ubicacion = trim((string)($input['ubicacion'] ?? ''));
            $tipo = ($input['tipo'] ?? 'perdido') === 'encontrado' ? 'encontrado' : 'perdido';
            $imagenBase64 = (string)($input['imagenBase64'] ?? '');
            $imagenMime = (string)($input['imagenMime'] ?? '');

            if (strlen($titulo) < 3 && $imagenBase64 === '') {
                $this->json(['ok' => false, 'error' => 'Escribe al menos 3 caracteres en el título o adjunta una imagen.'], 400);
            }

            $categorias = CategoriaModel::listarActivas();
            $validIds = array_column($categorias, 'id');
            $fallbackCat = CategoriaModel::inferirDesdeTexto($titulo . ' ' . $ubicacion);
            $fallbackDesc = "Objeto {$tipo}: " . ($titulo !== '' ? $titulo : 'reportado con imagen') . '.' .
                ($ubicacion !== '' ? " Ubicación reportada: {$ubicacion}." : '') .
                ' Se solicita contactar mediante reclamación en HallApp para verificar detalles de pertenencia.';

            $resultado = $this->consultarGemini($titulo, $ubicacion, $tipo, $categorias, $imagenBase64, $imagenMime);
            $origen = $resultado ? 'ia' : 'fallback';
            $categoriaId = ($resultado && in_array($resultado['categoriaIdSugerida'], $validIds, true))
                ? $resultado['categoriaIdSugerida']
                : $fallbackCat;
            $desc = ($resultado && trim($resultado['descripcionSugerida']) !== '')
                ? trim($resultado['descripcionSugerida'])
                : $fallbackDesc;

            $sugerenciaId = $this->registrarSugerenciaIA(
                $titulo !== '' ? $titulo : 'Imagen adjunta',
                $ubicacion,
                $desc,
                $categoriaId,
                $origen
            );

            $this->json([
                'ok' => true,
                'sugerenciaId' => $sugerenciaId,
                'categoriaIdSugerida' => $categoriaId,
                'descripcionSugerida' => $desc,
                'origen' => $origen,
            ]);
        }

        if ($method === 'POST' && $action === 'crear_publicacion') {
            if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                $this->json(['ok' => false, 'error' => 'La imagen supera el límite máximo permitido por el servidor (2 MB). Elige una imagen más liviana.'], 413);
            }
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión para reportar un objeto.'], 401);
            }
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $descripcion = trim((string)($_POST['descripcion'] ?? ''));
            $tipo = ($_POST['tipo'] ?? 'perdido') === 'encontrado' ? 'encontrado' : 'perdido';
            $categoriaId = trim((string)($_POST['categoriaId'] ?? 'otros'));
            $ciudad = trim((string)($_POST['ciudad'] ?? ''));
            $barrio = trim((string)($_POST['barrio'] ?? ''));
            $ubicacion = trim((string)($_POST['ubicacion'] ?? ''));

            if (strlen($titulo) < 3 || strlen($titulo) > 120) {
                $this->json(['ok' => false, 'error' => 'El título debe tener entre 3 y 120 caracteres.'], 400);
            }
            if (strlen($descripcion) < 10 || strlen($descripcion) > 1500) {
                $this->json(['ok' => false, 'error' => 'La descripción debe tener entre 10 y 1500 caracteres.'], 400);
            }

            $imgInfo = $this->procesarImagen();
            $usuarioId = $user['id'];
            $nueva = PublicacionModel::crear(
                compact('titulo', 'descripcion', 'tipo', 'categoriaId', 'ciudad', 'barrio', 'ubicacion', 'usuarioId'),
                $imgInfo['url'],
                $imgInfo['mime'],
                $imgInfo['bytes']
            );

            $sugerenciaId = trim((string)($_POST['sugerenciaId'] ?? ''));
            if ($sugerenciaId !== '' && !empty($nueva['id'])) {
                $this->vincularSugerenciaIA($sugerenciaId, (string)$nueva['id']);
            }

            $this->json(['ok' => true, 'publicacion' => $nueva], 201);
        }

        if ($method === 'POST' && $action === 'editar_publicacion') {
            if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
                $this->json(['ok' => false, 'error' => 'La imagen supera el límite máximo permitido por el servidor.'], 413);
            }
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión.'], 401);
            }
            $id = trim((string)($_POST['id'] ?? ''));
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $descripcion = trim((string)($_POST['descripcion'] ?? ''));
            $tipo = ($_POST['tipo'] ?? 'perdido') === 'encontrado' ? 'encontrado' : 'perdido';
            $categoriaId = trim((string)($_POST['categoriaId'] ?? 'otros'));
            $ciudad = trim((string)($_POST['ciudad'] ?? ''));
            $barrio = trim((string)($_POST['barrio'] ?? ''));
            $ubicacion = trim((string)($_POST['ubicacion'] ?? ''));

            if ($id === '' || strlen($titulo) < 3 || strlen($titulo) > 120) {
                $this->json(['ok' => false, 'error' => 'El título debe tener entre 3 y 120 caracteres.'], 400);
            }
            if (strlen($descripcion) < 10 || strlen($descripcion) > 1500) {
                $this->json(['ok' => false, 'error' => 'La descripción debe tener entre 10 y 1500 caracteres.'], 400);
            }

            $imgInfo = $this->procesarImagen();
            $ok = PublicacionModel::actualizar(
                $id,
                $user['id'],
                compact('titulo', 'descripcion', 'tipo', 'categoriaId', 'ciudad', 'barrio', 'ubicacion'),
                $imgInfo
            );
            if (!$ok) {
                $this->json(['ok' => false, 'error' => 'No tienes permiso para editar esta publicación.'], 403);
            }
            $this->json(['ok' => true, 'id' => $id]);
        }

        if ($method === 'POST' && $action === 'cerrar_publicacion') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión.'], 401);
            }
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $id = trim((string)($input['id'] ?? ''));
            $estado = trim((string)($input['estado'] ?? 'cerrada'));
            if (!in_array($estado, ['activa', 'cerrada', 'reclamada'], true)) {
                $this->json(['ok' => false, 'error' => 'Estado inválido.'], 400);
            }
            if (!PublicacionModel::cambiarEstadoPropio($id, $user['id'], $estado)) {
                $this->json(['ok' => false, 'error' => 'No tienes permiso para modificar esta publicación.'], 403);
            }
            $this->json(['ok' => true, 'estado' => $estado]);
        }

        if ($method === 'POST' && $action === 'eliminar_publicacion') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión.'], 401);
            }
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $id = trim((string)($input['id'] ?? ''));
            if (!PublicacionModel::eliminarPropio($id, $user['id'])) {
                $this->json(['ok' => false, 'error' => 'No tienes permiso para eliminar esta publicación.'], 403);
            }
            $this->json(['ok' => true]);
        }

        if ($method === 'POST' && $action === 'crear_reclamacion') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión para presentar una reclamación o escribir al publicador.'], 401);
            }
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $publicacionId = trim((string)($input['publicacionId'] ?? ''));
            $nombre = trim((string)($input['solicitanteNombre'] ?? ''));
            $contacto = trim((string)($input['solicitanteContacto'] ?? ''));
            $mensaje = trim((string)($input['mensaje'] ?? ''));

            if ($publicacionId === '' || strlen($nombre) < 2 || strlen($contacto) < 5 || strlen($mensaje) < 10) {
                $this->json(['ok' => false, 'error' => 'Completa todos los campos de la reclamación correctamente.'], 400);
            }

            $pub = PublicacionModel::obtenerPorId($publicacionId);
            if (!$pub) {
                $this->json(['ok' => false, 'error' => 'La publicación no existe.'], 404);
            }
            if (!empty($pub['usuarioId']) && $pub['usuarioId'] === $user['id']) {
                $this->json(['ok' => false, 'error' => 'No puedes presentar una reclamación sobre tu propia publicación.'], 400);
            }
            $nueva = ReclamacionModel::crear($publicacionId, $nombre, $contacto, $mensaje, $user['id']);
            $this->json(['ok' => true, 'reclamacion' => $nueva], 201);
        }

        if ($method === 'POST' && $action === 'gestionar_reclamacion') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión para revisar reclamaciones.'], 401);
            }
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $recId = trim((string)($input['reclamacionId'] ?? ''));
            $estado = trim((string)($input['estado'] ?? ''));
            $observacion = substr(trim((string)($input['observacion'] ?? '')), 0, 500);
            if ($recId === '' || !in_array($estado, ['en_revision', 'aprobada', 'rechazada'], true)) {
                $this->json(['ok' => false, 'error' => 'Estado no válido.'], 400);
            }
            if (!ReclamacionModel::puedeGestionar($recId, $user['id'], $user['rol_codigo'] ?? '')) {
                $this->json(['ok' => false, 'error' => 'Solo el dueño de la publicación puede gestionar este mensaje.'], 403);
            }
            ReclamacionModel::actualizarEstado($recId, $estado, $user['id'], $observacion);
            if ($observacion !== '') {
                ReclamacionModel::agregarMensaje($recId, $user['id'], $user['nombre'], $observacion);
            }
            $this->json(['ok' => true]);
        }

        if ($method === 'POST' && $action === 'enviar_mensaje_chat') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión para enviar mensajes.'], 401);
            }
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $recId = trim((string)($input['reclamacionId'] ?? ''));
            $mensaje = trim((string)($input['mensaje'] ?? ''));

            if ($recId === '' || strlen($mensaje) < 1 || strlen($mensaje) > 1000) {
                $this->json(['ok' => false, 'error' => 'Escribe un mensaje válido (1 a 1000 caracteres).'], 400);
            }
            if (!ReclamacionModel::puedeParticiparEnChat($recId, $user['id'], $user['rol_codigo'] ?? '')) {
                $this->json(['ok' => false, 'error' => 'No tienes permiso para participar en este chat.'], 403);
            }
            $msg = ReclamacionModel::agregarMensaje($recId, $user['id'], $user['nombre'], $mensaje);
            $this->json(['ok' => true, 'mensaje' => $msg], 201);
        }

        $this->json(['ok' => false, 'error' => 'Acción no encontrada.'], 404);
    }

    private function procesarImagen(): array
    {
        if (!isset($_FILES['imagen']) || ($_FILES['imagen']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return ['url' => null, 'mime' => null, 'bytes' => null];
        }
        $file = $_FILES['imagen'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->json(['ok' => false, 'error' => 'Error al subir la imagen.'], 400);
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            $this->json(['ok' => false, 'error' => 'La imagen no debe superar 10 MB.'], 400);
        }
        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $mimeMap = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        if (!isset($mimeMap[$ext])) {
            $this->json(['ok' => false, 'error' => 'Formato no permitido. Usa JPG, PNG o WEBP.'], 400);
        }
        if (!is_dir(Database::UPLOADS_DIR)) {
            mkdir(Database::UPLOADS_DIR, 0775, true);
        }
        $safeName = 'img_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], Database::UPLOADS_DIR . '/' . $safeName)) {
            $this->json(['ok' => false, 'error' => 'No se pudo guardar la imagen en el servidor.'], 500);
        }
        return [
            'url' => 'uploads/' . $safeName,
            'mime' => $mimeMap[$ext],
            'bytes' => (int)$file['size'],
        ];
    }

    private function consultarGemini(
        string $titulo,
        string $ubicacion,
        string $tipo,
        array $categorias,
        string $imagenBase64 = '',
        string $imagenMime = ''
    ): ?array {
        Database::loadEnv();
        $apiKey = getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? '');
        if ($apiKey === '') {
            return null;
        }

        $listaCats = implode(', ', array_map(fn(array $c): string => "{$c['id']}: {$c['nombre']}", $categorias));
        $prompt = "Eres un asistente para una plataforma de objetos perdidos (HallApp).\n"
            . "Genera una descripción clara, breve y útil en español (máximo 320 caracteres) para un objeto {$tipo}.\n"
            . "Título: \"" . ($titulo !== '' ? $titulo : 'ver imagen adjunta') . "\". Ubicación: \"" . ($ubicacion !== '' ? $ubicacion : 'no especificada') . "\".\n"
            . "Elige exactamente un categoriaId de esta lista: [{$listaCats}].\n"
            . 'Responde SOLO JSON válido con las claves "descripcionSugerida" y "categoriaIdSugerida".';

        $parts = [['text' => $prompt]];
        if ($imagenBase64 !== '' && in_array($imagenMime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $imagenMime,
                    'data' => $imagenBase64,
                ],
            ];
        }

        $body = json_encode([
            'contents' => [['parts' => $parts]],
            'generationConfig' => ['responseMimeType' => 'application/json'],
        ]);

        $ctx = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $body,
                'timeout' => 8,
                'ignore_errors' => true,
            ],
        ]);

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent?key=' . urlencode($apiKey);
        $raw = @file_get_contents($url, false, $ctx);
        if (!$raw) {
            return null;
        }

        $json = json_decode($raw, true);
        $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? '';
        $parsed = json_decode((string)$text, true);
        if (!is_array($parsed) || empty($parsed['descripcionSugerida'])) {
            return null;
        }
        return [
            'descripcionSugerida' => (string)$parsed['descripcionSugerida'],
            'categoriaIdSugerida' => (string)($parsed['categoriaIdSugerida'] ?? 'otros'),
        ];
    }

    private function registrarSugerenciaIA(string $titulo, string $notas, string $desc, string $catId, string $origen): ?string
    {
        try {
            $pdo = Database::pdo();
            if ($pdo === null) {
                return null;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO sugerencias_ia (titulo_entrada, notas_entrada, descripcion_sugerida, categoria_sugerida_id, origen)
                 VALUES (:titulo, :notas, :desc, :cat, :origen)
                 RETURNING id'
            );
            $stmt->execute([
                ':titulo' => substr($titulo, 0, 120),
                ':notas' => $notas !== '' ? substr($notas, 0, 300) : null,
                ':desc' => substr($desc, 0, 1500),
                ':cat' => $catId,
                ':origen' => $origen,
            ]);
            $id = $stmt->fetchColumn();
            return $id ? (string)$id : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function vincularSugerenciaIA(string $sugerenciaId, string $publicacionId): void
    {
        try {
            $pdo = Database::pdo();
            if ($pdo === null) {
                return;
            }
            $stmt = $pdo->prepare(
                'UPDATE sugerencias_ia
                 SET publicacion_id = :pub_id, aceptada_por_usuario = TRUE
                 WHERE id = :id'
            );
            $stmt->execute([
                ':pub_id' => $publicacionId,
                ':id' => $sugerenciaId,
            ]);
        } catch (\Throwable) {
            // No bloquear la publicación si falla la auditoría
        }
    }

    private function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
