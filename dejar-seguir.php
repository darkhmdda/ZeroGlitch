<?php
require_once __DIR__ . "/includes/seguridad.php";
csrf_verificar($_GET["csrf"] ?? null);
require_once "config/db.php";

if (!isset($_SESSION["usuario_id"]) || ($_SESSION["usuario_rol"] ?? "") !== "usuario") {
    header("Location: login.php");
    exit;
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: index.php");
    exit;
}

$id_seguidor = $_SESSION["usuario_id"];
$id_seguido = (int) $_GET["id"];

$sql = "
    DELETE FROM seguidores
    WHERE id_seguidor = :id_seguidor
    AND id_seguido = :id_seguido
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "id_seguidor" => $id_seguidor,
    "id_seguido" => $id_seguido
]);

header("Location: usuario.php?id=" . $id_seguido);
exit;
?>