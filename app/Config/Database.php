<?php
declare(strict_types=1);

namespace App\Config;

use PDO;

class Database
{
    public const DATA_DIR = __DIR__ . '/../../data';
    public const UPLOADS_DIR = __DIR__ . '/../../public/uploads';
    private static ?PDO $pdo = null;
    private static bool $envLoaded = false;

    public static function loadEnv(): void
    {
        if (self::$envLoaded) {
            return;
        }
        self::$envLoaded = true;
        $envPath = __DIR__ . '/../../.env';
        if (!file_exists($envPath)) {
            return;
        }
        foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }
            [$k, $v] = explode('=', $line, 2);
            $k = trim($k);
            $v = trim($v, " \t\n\r\0\x0B\"'");
            if ($k !== '' && getenv($k) === false) {
                putenv("{$k}={$v}");
                $_ENV[$k] = $v;
            }
        }
    }

    /**
     * Devuelve conexión PDO a PostgreSQL usando config/database.php (estilo Dentix)
     * o DATABASE_URL en .env si está definida.
     */
    public static function pdo(): ?PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        // 1. Prioridad: config/database.php (estilo Dentix)
        $configFile = __DIR__ . '/../../config/database.php';
        if (file_exists($configFile)) {
            $conexion = null;
            require $configFile;
            if ($conexion instanceof PDO) {
                self::$pdo = $conexion;
                return self::$pdo;
            }
        }

        // 2. Alternativa: DATABASE_URL en .env
        self::loadEnv();
        $url = getenv('DATABASE_URL') ?: ($_ENV['DATABASE_URL'] ?? '');
        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (!$parts || empty($parts['host']) || empty($parts['path'])) {
            return null;
        }

        $host = $parts['host'];
        $port = $parts['port'] ?? 5432;
        $db = ltrim($parts['path'], '/');
        $user = rawurldecode($parts['user'] ?? '');
        $pass = rawurldecode($parts['pass'] ?? '');
        parse_str($parts['query'] ?? '', $query);
        $sslmode = $query['sslmode'] ?? 'require';

        $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode={$sslmode}";
        self::$pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        return self::$pdo;
    }

    public static function read(string $filename): array
    {
        $path = self::DATA_DIR . '/' . $filename;
        if (!file_exists($path)) {
            return [];
        }
        $raw = file_get_contents($path);
        $decoded = json_decode($raw ?: '[]', true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function write(string $filename, array $data): void
    {
        if (!is_dir(self::DATA_DIR)) {
            mkdir(self::DATA_DIR, 0775, true);
        }
        $path = self::DATA_DIR . '/' . $filename;
        file_put_contents(
            $path,
            json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }
}
