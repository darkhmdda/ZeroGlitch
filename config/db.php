<?php
// Valores por defecto de XAMPP. Para un hosting, copia db.local.ejemplo.php
// como db.local.php y pon ahí tus datos (ese archivo no se sube a GitHub).
$host = "127.0.0.1";
$puerto = 3306;
$dbname = "zero_glitch";
$user = "root";
$password = "";

if (is_file(__DIR__ . "/db.local.php")) {
    require __DIR__ . "/db.local.php";
}

try {
    $pdo = new PDO("mysql:host=$host;port=$puerto;dbname=$dbname;charset=utf8mb4", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    require_once dirname(__DIR__) . "/includes/esquema.php";
    zg_preparar($pdo);
} catch (PDOException $e) {
    error_log("Error de conexion: " . $e->getMessage());
    http_response_code(500);
    exit("No se pudo conectar con la base de datos. Inténtalo más tarde.");
}
