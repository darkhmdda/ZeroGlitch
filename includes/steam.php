<?php
// Importa los datos basicos de una guia publica de Steam (no copia el articulo)

function steam_url_valida($url) {
    $p = parse_url(trim($url));
    if (!$p || ($p["scheme"] ?? "") !== "https"
        || !in_array(strtolower($p["host"] ?? ""), ["steamcommunity.com", "www.steamcommunity.com"], true)
        || isset($p["port"]) || isset($p["user"])
        || rtrim($p["path"] ?? "", "/") !== "/sharedfiles/filedetails") {
        return null;
    }
    parse_str($p["query"] ?? "", $q);
    $id = $q["id"] ?? "";
    return is_string($id) && preg_match('/^\d{5,20}$/', $id)
        ? "https://steamcommunity.com/sharedfiles/filedetails/?id=" . $id : null;
}

function steam_descargar($url) {
    if (!function_exists("curl_init")) {
        throw new RuntimeException("Activa la extensión curl en php.ini.");
    }
    $cuerpo = "";
    $c = curl_init($url);
    curl_setopt_array($c, [
        CURLOPT_TIMEOUT => 12,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        CURLOPT_USERAGENT => "ZeroGlitch/1.0",
        CURLOPT_WRITEFUNCTION => function ($c, $parte) use (&$cuerpo) {
            $cuerpo .= $parte;
            return strlen($cuerpo) > 3 * 1024 * 1024 ? 0 : strlen($parte);
        },
    ]);
    // XAMPP no siempre trae certificados configurados: usar los de Windows
    if (PHP_OS_FAMILY === "Windows" && defined("CURLSSLOPT_NATIVE_CA")) {
        curl_setopt($c, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
    $ok = curl_exec($c);
    $codigo = curl_getinfo($c, CURLINFO_HTTP_CODE);
    $detalle = curl_error($c);
    curl_close($c);

    if ($ok === false) {
        error_log("Steam: " . $detalle);
        throw new RuntimeException("No se pudo conectar con Steam. Revisa tu internet.");
    }
    if ($codigo !== 200) {
        throw new RuntimeException("Steam respondió con el código $codigo. La guía puede ser privada o ya no existir.");
    }
    return $cuerpo;
}

function steam_datos($html) {
    libxml_use_internal_errors(true);
    $d = new DOMDocument();
    $d->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $x = new DOMXPath($d);
    $texto = fn($ruta) => trim($x->evaluate("string($ruta)"));

    $titulo = $texto('//div[contains(@class,"workshopItemTitle")]')
        ?: $texto('//meta[@property="og:title"]/@content') ?: $texto('//title');
    $titulo = preg_replace('/^Steam Community\s*::\s*(Guide|Guía)\s*::\s*/iu', '', $titulo);
    $titulo = preg_replace('/\s*::\s*Steam Community.*$/iu', '', $titulo);

    if ($titulo === "" || stripos($titulo, "Error") === 0) {
        throw new RuntimeException("No encontré una guía en ese enlace.");
    }

    $autor = $texto('//div[contains(@class,"friendBlockContent")]/text()[1]');
    $desc = $texto('//meta[@property="og:description"]/@content') ?: $texto('//meta[@name="Description"]/@content')
        ?: $texto('//meta[@name="description"]/@content');

    return [
        "titulo" => mb_substr($titulo, 0, 150),
        "autor" => mb_substr($autor !== "" ? $autor : "Autor no identificado", 0, 80),
        "descripcion" => mb_substr($desc, 0, 250),
    ];
}
