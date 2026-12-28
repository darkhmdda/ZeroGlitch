<?php
require_once __DIR__ . "/includes/seguridad.php";
csrf_verificar($_GET["csrf"] ?? null);
if (session_status() === PHP_SESSION_NONE) {
}

require_once "config/db.php";

$id_usuario = null;

if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin") {
    $id_usuario = $_SESSION["admin_id"];
} elseif (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario") {
    $id_usuario = $_SESSION["usuario_id"];
} else {
    header("Location: login.php");
    exit;
}

$id_guia = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id_guia) {
    header("Location: guias.php");
    exit;
}

$sqlExisteGuia = "
    SELECT COUNT(*)
    FROM guias
    WHERE id_guia = :id_guia
    AND estado = 'aprobada'
";

$stmtExisteGuia = $pdo->prepare($sqlExisteGuia);
$stmtExisteGuia->execute([
    "id_guia" => $id_guia
]);

if ($stmtExisteGuia->fetchColumn() == 0) {
    header("Location: guias.php");
    exit;
}

$sqlExisteFavorito = "
    SELECT COUNT(*)
    FROM guia_favoritos
    WHERE id_guia = :id_guia
    AND id_usuario = :id_usuario
";

$stmtExisteFavorito = $pdo->prepare($sqlExisteFavorito);
$stmtExisteFavorito->execute([
    "id_guia" => $id_guia,
    "id_usuario" => $id_usuario
]);

if ($stmtExisteFavorito->fetchColumn() > 0) {
    $sqlEliminar = "
        DELETE FROM guia_favoritos
        WHERE id_guia = :id_guia
        AND id_usuario = :id_usuario
    ";

    $stmtEliminar = $pdo->prepare($sqlEliminar);
    $stmtEliminar->execute([
        "id_guia" => $id_guia,
        "id_usuario" => $id_usuario
    ]);
} else {
    $sqlInsertar = "
        INSERT INTO guia_favoritos (
            id_guia,
            id_usuario
        ) VALUES (
            :id_guia,
            :id_usuario
        )
    ";

    $stmtInsertar = $pdo->prepare($sqlInsertar);
    $stmtInsertar->execute([
        "id_guia" => $id_guia,
        "id_usuario" => $id_usuario
    ]);
}

header("Location: guia.php?id=" . $id_guia);
exit;
?>
