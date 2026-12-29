<?php
// Guarda una imagen subida tras comprobar su contenido. Devuelve el nombre o null si no se envio.
function zg_guardar_imagen($archivo) {
    if (!$archivo || ($archivo["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($archivo["error"] !== UPLOAD_ERR_OK || $archivo["size"] > 2 * 1024 * 1024) {
        throw new RuntimeException("La imagen no se pudo subir. El máximo es 2 MB.");
    }
    $tipos = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif", IMAGETYPE_WEBP => "webp"];
    $info = @getimagesize($archivo["tmp_name"]);
    if (!$info || !isset($tipos[$info[2]])) {
        throw new RuntimeException("El archivo no es una imagen JPG, PNG, GIF o WEBP.");
    }
    $carpeta = dirname(__DIR__) . "/assets/img/guias/";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }
    $nombre = "u_" . bin2hex(random_bytes(10)) . "." . $tipos[$info[2]];
    if (!move_uploaded_file($archivo["tmp_name"], $carpeta . $nombre)) {
        throw new RuntimeException("No se pudo guardar la imagen.");
    }
    return $nombre;
}
