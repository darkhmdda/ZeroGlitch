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
$tipo = $_GET["tipo"] ?? "";

if (!$id_guia || !in_array($tipo, ["like", "dislike"])) {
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

$sqlReaccionActual = "
    SELECT tipo
    FROM guia_reacciones
    WHERE id_guia = :id_guia
    AND id_usuario = :id_usuario
    LIMIT 1
";

$stmtReaccionActual = $pdo->prepare($sqlReaccionActual);
$stmtReaccionActual->execute([
    "id_guia" => $id_guia,
    "id_usuario" => $id_usuario
]);

$reaccionActual = $stmtReaccionActual->fetchColumn();

if ($reaccionActual === $tipo) {
    $sqlEliminar = "
        DELETE FROM guia_reacciones
        WHERE id_guia = :id_guia
        AND id_usuario = :id_usuario
    ";

    $stmtEliminar = $pdo->prepare($sqlEliminar);
    $stmtEliminar->execute([
        "id_guia" => $id_guia,
        "id_usuario" => $id_usuario
    ]);
} elseif ($reaccionActual) {
    $sqlActualizar = "
        UPDATE guia_reacciones
        SET tipo = :tipo
        WHERE id_guia = :id_guia
        AND id_usuario = :id_usuario
    ";

    $stmtActualizar = $pdo->prepare($sqlActualizar);
    $stmtActualizar->execute([
        "tipo" => $tipo,
        "id_guia" => $id_guia,
        "id_usuario" => $id_usuario
    ]);
} else {
    $sqlInsertar = "
        INSERT INTO guia_reacciones (
            id_guia,
            id_usuario,
            tipo
        ) VALUES (
            :id_guia,
            :id_usuario,
            :tipo
        )
    ";

    $stmtInsertar = $pdo->prepare($sqlInsertar);
    $stmtInsertar->execute([
        "id_guia" => $id_guia,
        "id_usuario" => $id_usuario,
        "tipo" => $tipo
    ]);
}

header("Location: guia.php?id=" . $id_guia);
exit;
?>
