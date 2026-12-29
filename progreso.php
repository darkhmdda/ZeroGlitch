<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
header("Content-Type: application/json; charset=utf-8");

$id_usuario = zg_usuario();
$guia = (int) ($_REQUEST["id"] ?? 0);
if (!$id_usuario || !$guia) {
    http_response_code(403);
    exit("{}");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $hechos = json_decode($_POST["hechos"] ?? "", true);
    if (!is_array($hechos) || strlen($_POST["hechos"]) > 500000) {
        http_response_code(400);
        exit("{}");
    }
    $hechos = array_values(array_unique(array_filter($hechos, "is_string")));
    $total = max(0, min(5000, (int) ($_POST["total"] ?? 0)));
    $pdo->prepare("REPLACE INTO progreso (id_usuario, id_guia, hechos, completados, total) VALUES (?, ?, ?, ?, ?)")
        ->execute([$id_usuario, $guia, json_encode($hechos, JSON_UNESCAPED_UNICODE), min(count($hechos), $total), $total]);
    exit('{"ok":true}');
}

$s = $pdo->prepare("SELECT hechos FROM progreso WHERE id_usuario = ? AND id_guia = ?");
$s->execute([$id_usuario, $guia]);
$h = $s->fetchColumn();
echo json_encode(["hechos" => $h === false ? null : json_decode($h)]);
