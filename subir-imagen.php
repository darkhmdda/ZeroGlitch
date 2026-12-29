<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once __DIR__ . "/includes/subidas.php";
header("Content-Type: application/json; charset=utf-8");

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !zg_usuario()) {
    http_response_code(403);
    exit(json_encode(["error" => "Inicia sesión."]));
}
try {
    $nombre = zg_guardar_imagen($_FILES["imagen"] ?? null);
    if (!$nombre) {
        throw new RuntimeException("Elige una imagen.");
    }
    echo json_encode(["url" => "assets/img/guias/" . $nombre]);
} catch (RuntimeException $e) {
    http_response_code(400);
    echo json_encode(["error" => $e->getMessage()]);
}
