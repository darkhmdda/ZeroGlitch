<?php
// Para compartir la página por internet: solo entrega las páginas y los recursos.
// Sin esto, cualquiera podría descargar database.sql.
$ruta = rawurldecode((string) parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH));
$pagina = preg_match('#^/((admin/)?[a-z0-9-]+\.php|admin/?)?$#D', $ruta) && $ruta !== "/router.php";
$recurso = strpos($ruta, "..") === false
    && preg_match('#^/assets/[^\\\\:]+\.(css|js|png|jpe?g|gif|webp|ico|svg)$#iD', $ruta);
if (!$pagina && !$recurso) {
    http_response_code(404);
    exit("No encontrado");
}
return false;
