<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
$id_usuario = zg_exigir_sesion();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: guias.php");
    exit;
}
$guia = (int) ($_POST["id_guia"] ?? 0);
$id = (int) ($_POST["id_comentario"] ?? 0);
$accion = $_POST["accion"] ?? "";

if ($accion === "agregar") {
    $texto = trim($_POST["texto"] ?? "");
    $s = $pdo->prepare("SELECT COUNT(*) FROM guias WHERE id_guia = ? AND estado = 'aprobada'");
    $s->execute([$guia]);
    if ($texto !== "" && $s->fetchColumn() && time() - ($_SESSION["ultimo_comentario"] ?? 0) >= 10) {
        $pdo->prepare("INSERT INTO comentarios (id_guia, id_usuario, texto) VALUES (?, ?, ?)")
            ->execute([$guia, $id_usuario, mb_substr($texto, 0, 1000)]);
        $_SESSION["ultimo_comentario"] = time();
    } else {
        $_SESSION["aviso_comentario"] = "No se publicó. Escribe algo y espera 10 segundos entre comentarios.";
    }
} elseif ($accion === "reportar") {
    $pdo->prepare("UPDATE comentarios SET reportado = 1 WHERE id_comentario = ?")->execute([$id]);
    $_SESSION["aviso_comentario"] = "Gracias. Un administrador revisará el comentario.";
} elseif ($accion === "borrar") {
    $sql = "DELETE FROM comentarios WHERE id_comentario = ?";
    $valores = [$id];
    if (!zg_es_admin()) {
        $sql .= " AND id_usuario = ?";
        $valores[] = $id_usuario;
    }
    $pdo->prepare($sql)->execute($valores);
} elseif ($accion === "conservar" && zg_es_admin()) {
    $pdo->prepare("UPDATE comentarios SET reportado = 0 WHERE id_comentario = ?")->execute([$id]);
}

header("Location: " . (($_POST["volver"] ?? "") === "admin" ? "admin/comentarios.php" : "guia.php?id=$guia#comentarios"));
