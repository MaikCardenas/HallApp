<?php
// Copia este archivo como config/database.php y coloca tus credenciales de Neon o PostgreSQL local
$host = '127.0.0.1';          // En Neon: ep-xxxx.us-east-2.aws.neon.tech
$port = '5432';
$dbname = 'hallapp_db';       // En Neon: neondb (o el nombre de tu BD)
$user = 'TU_USUARIO_POSTGRES';
$password = 'TU_CONTRASENA';
$sslmode = 'require';         // 'require' para Neon, 'prefer' para PostgreSQL local

try {
    $conexion = new PDO("pgsql:host=$host;port=$port;dbname=$dbname;sslmode=$sslmode", $user, $password);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    exit('Error de conexión a PostgreSQL: ' . $e->getMessage());
}
