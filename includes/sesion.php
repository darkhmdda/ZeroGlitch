<?php
// Devuelve el id de quien inicio sesion (usuario o admin), o null
function zg_es_admin() {
    return isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin";
}

function zg_usuario() {
    if (zg_es_admin()) {
        return (int) $_SESSION["admin_id"];
    }
    return ($_SESSION["usuario_rol"] ?? "") === "usuario" && isset($_SESSION["usuario_id"])
        ? (int) $_SESSION["usuario_id"] : null;
}

function zg_exigir_sesion() {
    $id = zg_usuario();
    if (!$id) {
        header("Location: login.php");
        exit;
    }
    return $id;
}
