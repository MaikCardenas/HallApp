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

            $this->json([
                'ok' => true,
                'categorias' => CategoriaModel::listarActivas(),
                'publicaciones' => PublicacionModel::listar($texto, $cat, $tipo),
            ]);
        }

        if ($method === 'GET' && $action === 'reclamaciones') {
            $this->json([
                'ok' => true,
                'reclamaciones' => ReclamacionModel::listarConTitulo(),
            ]);
        }

        if ($method === 'POST' && $action === 'sugerir_ia') {
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $titulo = trim((string)($input['titulo'] ?? ''));
            $ubicacion = trim((string)($input['ubicacion'] ?? ''));
            $tipo = ($input['tipo'] ?? 'perdido') === 'encontrado' ? 'encontrado' : 'perdido';

            if (strlen($titulo) < 3) {
                $this->json(['ok' => false, 'error' => 'Escribe al menos 3 caracteres en el título.'], 400);
            }

            $categorias = CategoriaModel::listarActivas();
            $validIds = array_column($categorias, 'id');
            $fallbackCat = CategoriaModel::inferirDesdeTexto($titulo . ' ' . $ubicacion);
            $fallbackDesc = "Objeto {$tipo}: {$titulo}." .
                ($ubicacion !== '' ? " Ubicación reportada: {$ubicacion}." : '') .
                ' Se solicita contactar mediante reclamación en HallApp para verificar detalles de pertenencia.';

            $resultado = $this->consultarGemini($titulo, $ubicacion, $tipo, $categorias);
            $origen = $resultado ? 'ia' : 'fallback';
            $categoriaId = ($resultado && in_array($resultado['categoriaIdSugerida'], $validIds, true))
                ? $resultado['categoriaIdSugerida']
                : $fallbackCat;
            $desc = ($resultado && trim($resultado['descripcionSugerida']) !== '')
                ? trim($resultado['descripcionSugerida'])
                : $fallbackDesc;

            $this->registrarSugerenciaIA($titulo, $ubicacion, $desc, $categoriaId, $origen);

            $this->json([
                'ok' => true,
                'categoriaIdSugerida' => $categoriaId,
                'descripcionSugerida' => $desc,
                'origen' => $origen,
            ]);
        }

        if ($method === 'POST' && $action === 'crear_publicacion') {
            $user = Auth::user();
            if ($user === null) {
                $this->json(['ok' => false, 'error' => 'Debes iniciar sesión para reportar un objeto.'], 401);
            }
            $titulo = trim((string)($_POST['titulo'] ?? ''));
            $descripcion = trim((string)($_POST['descripcion'] ?? ''));
            $tipo = ($_POST['tipo'] ?? 'perdido') === 'encontrado' ? 'encontrado' : 'perdido';
            $categoriaId = trim((string)($_POST['categoriaId'] ?? 'otros'));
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
                compact('titulo', 'descripcion', 'tipo', 'categoriaId', 'ubicacion', 'usuarioId'),
                $imgInfo['url'],
                $imgInfo['mime'],
                $imgInfo['bytes']
            );
            $this->json(['ok' => true, 'publicacion' => $nueva], 201);
        }

        if ($method === 'POST' && $action === 'crear_reclamacion') {
            $input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];
            $publicacionId = trim((string)($input['publicacionId'] ?? ''));
            $nombre = trim((string)($input['solicitanteNombre'] ?? ''));
            $contacto = trim((string)($input['solicitanteContacto'] ?? ''));
            $mensaje = trim((string)($input['mensaje'] ?? ''));

            if ($publicacionId === '' || strlen($nombre) < 2 || strlen($contacto) < 5 || strlen($mensaje) < 10) {
                $this->json(['ok' => false, 'error' => 'Completa todos los campos de la reclamación correctamente.'], 400);
            }

            $user = Auth::user();
            $nueva = ReclamacionModel::crear($publicacionId, $nombre, $contacto, $mensaje, $user['id'] ?? null);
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
            ReclamacionModel::actualizarEstado($recId, $estado, $user['id'], $observacion);
            $this->json(['ok' => true]);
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
        if ($file['size'] > 5 * 1024 * 1024) {
            $this->json(['ok' => false, 'error' => 'La imagen no debe superar 5 MB.'], 400);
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

    private function consultarGemini(string $titulo, string $ubicacion, string $tipo, array $categorias): ?array
    {
        Database::loadEnv();
        $apiKey = getenv('GEMINI_API_KEY') ?: ($_ENV['GEMINI_API_KEY'] ?? '');
        if ($apiKey === '') {
            return null;
        }

        $listaCats = implode(', ', array_map(fn(array $c): string => "{$c['id']}: {$c['nombre']}", $categorias));
        $prompt = "Eres un asistente para una plataforma de objetos perdidos (HallApp).\n"
            . "Genera una descripción clara, breve y útil en español (máximo 320 caracteres) para un objeto {$tipo}.\n"
            . "Título: \"{$titulo}\". Ubicación: \"" . ($ubicacion !== '' ? $ubicacion : 'no especificada') . "\".\n"
            . "Elige exactamente un categoriaId de esta lista: [{$listaCats}].\n"
            . 'Responde SOLO JSON válido con las claves "descripcionSugerida" y "categoriaIdSugerida".';

        $body = json_encode([
            'contents' => [['parts' => [['text' => $prompt]]]],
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

    private function registrarSugerenciaIA(string $titulo, string $notas, string $desc, string $catId, string $origen): void
    {
        try {
            $pdo = Database::pdo();
            if ($pdo === null) {
                return;
            }
            $stmt = $pdo->prepare(
                'INSERT INTO sugerencias_ia (titulo_entrada, notas_entrada, descripcion_sugerida, categoria_sugerida_id, origen)
                 VALUES (:titulo, :notas, :desc, :cat, :origen)'
            );
            $stmt->execute([
                ':titulo' => substr($titulo, 0, 120),
                ':notas' => $notas !== '' ? substr($notas, 0, 300) : null,
                ':desc' => substr($desc, 0, 1500),
                ':cat' => $catId,
                ':origen' => $origen,
            ]);
        } catch (\Throwable) {
            // No bloquear la UI si falla el registro de auditoría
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
