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

if ($id_seguidor === $id_seguido) {
    header("Location: perfil.php");
    exit;
}

$sqlExiste = "
    SELECT COUNT(*)
    FROM usuarios
    WHERE id_usuario = :id_usuario
    AND estado = 'activo'
";

$stmtExiste = $pdo->prepare($sqlExiste);
$stmtExiste->execute([
    "id_usuario" => $id_seguido
]);

if ($stmtExiste->fetchColumn() == 0) {
    header("Location: index.php");
    exit;
}

$sql = "
    INSERT IGNORE INTO seguidores (
        id_seguidor,
        id_seguido
    ) VALUES (
        :id_seguidor,
        :id_seguido
    )
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "id_seguidor" => $id_seguidor,
    "id_seguido" => $id_seguido
]);

header("Location: usuario.php?id=" . $id_seguido);
exit;
?>