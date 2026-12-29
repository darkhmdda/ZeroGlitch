<?php
// Importa una guia publica de Steam con su contenido, dando credito al autor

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

function steam_clase($nodo, $clase) {
    return in_array($clase, preg_split('/\s+/', $nodo->getAttribute("class")), true);
}

// Steam envuelve los enlaces externos en "linkfilter"
function steam_enlace($url) {
    if (str_contains($url, "steamcommunity.com/linkfilter/")) {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
        $url = $q["u"] ?? $q["url"] ?? $url;
    }
    return is_string($url) && preg_match('#^https?://#i', $url) ? $url : "";
}

// Convierte el formato de Steam al HTML que admite Zero Glitch
function steam_convertir($nodo) {
    $html = "";
    foreach ($nodo->childNodes as $h) {
        if ($h->nodeType === XML_TEXT_NODE) {
            $html .= htmlspecialchars($h->nodeValue);
            continue;
        }
        if ($h->nodeType !== XML_ELEMENT_NODE) {
            continue;
        }
        $t = strtolower($h->nodeName);
        if (in_array($t, ["script", "style", "noscript"], true)) {
            continue;
        }
        if ($t === "br") {
            $html .= "<br>";
            continue;
        }
        if ($t === "img") {
            $src = $h->getAttribute("src");
            if (str_starts_with($src, "https://")) {
                $html .= '<img src="' . htmlspecialchars($src) . '" alt="">';
            }
            continue;
        }
        if ($t === "iframe") {
            $src = steam_enlace($h->getAttribute("src"));
            if ($src) {
                $html .= '<p><a href="' . htmlspecialchars($src) . '">Ver video</a></p>';
            }
            continue;
        }

        $dentro = steam_convertir($h);
        $video = $h->getAttribute("data-youtube");

        if ($video !== "" && preg_match('/^[\w-]{6,20}$/', $video)) {
            $html .= '<p><a href="https://www.youtube.com/watch?v=' . $video . '">Ver video en YouTube</a></p>';
        } elseif (steam_clase($h, "bb_h1") || steam_clase($h, "bb_h2") || steam_clase($h, "bb_h3")) {
            $html .= "<h3>$dentro</h3>";
        } elseif (steam_clase($h, "bb_spoiler")) {
            $html .= "<details><summary>Spoiler</summary>$dentro</details>";
        } elseif (steam_clase($h, "bb_table")) {
            $html .= "<table>$dentro</table>";
        } elseif (steam_clase($h, "bb_table_tr")) {
            $html .= "<tr>$dentro</tr>";
        } elseif (steam_clase($h, "bb_table_th")) {
            $html .= "<th>$dentro</th>";
        } elseif (steam_clase($h, "bb_table_td")) {
            $html .= "<td>$dentro</td>";
        } elseif ($t === "b" || $t === "strong") {
            $html .= "<strong>$dentro</strong>";
        } elseif ($t === "i" || $t === "em") {
            $html .= "<em>$dentro</em>";
        } elseif (in_array($t, ["ul", "ol", "li", "blockquote", "p"], true)) {
            $html .= "<$t>$dentro</$t>";
        } elseif ($t === "a") {
            $href = steam_enlace($h->getAttribute("href"));
            // Un enlace que solo amplia una imagen no hace falta
            $soloImagen = $h->getElementsByTagName("img")->length > 0;
            $html .= ($href && !$soloImagen) ? '<a href="' . htmlspecialchars($href) . "\">$dentro</a>" : $dentro;
        } else {
            $html .= $t === "div" ? $dentro . "<br>" : $dentro;
        }
    }
    return $html;
}

function steam_datos($html) {
    libxml_use_internal_errors(true);
    $d = new DOMDocument();
    $d->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $x = new DOMXPath($d);
    $texto = fn($ruta) => trim($x->evaluate("string($ruta)"));
    $con = fn($c) => "contains(concat(' ', normalize-space(@class), ' '), ' $c ')";

    $titulo = $texto("//div[" . $con("workshopItemTitle") . "]") ?: $texto('//meta[@property="og:title"]/@content');
    $titulo = preg_replace('/^Steam Community\s*::\s*(Guide|Guía)\s*::\s*/iu', '', $titulo);

    $contenido = "";
    $intro = $x->query("//div[" . $con("guideTopDescription") . "]")->item(0);
    if ($intro) {
        $contenido .= steam_convertir($intro) . "\n";
    }
    $secciones = 0;
    foreach ($x->query("//div[" . $con("subSection") . "]") as $seccion) {
        $nombre = trim($x->evaluate("string(.//div[" . $con("subSectionTitle") . "])", $seccion));
        $cuerpo = $x->query(".//div[" . $con("subSectionDesc") . "]", $seccion)->item(0);
        if (!$cuerpo) {
            continue;
        }
        $contenido .= "<h2>" . htmlspecialchars($nombre) . "</h2>\n" . steam_convertir($cuerpo) . "\n";
        $secciones++;
    }

    if ($titulo === "" || $secciones === 0) {
        throw new RuntimeException("No pude leer el contenido. La guía puede ser privada o Steam cambió su formato.");
    }

    $autor = $texto("//div[" . $con("friendBlockContent") . "]/text()[1]");
    $desc = $texto('//meta[@property="og:description"]/@content') ?: trim($intro ? $intro->textContent : "") ?: $titulo;

    return [
        "titulo" => mb_substr($titulo, 0, 150),
        "autor" => mb_substr($autor !== "" ? $autor : "Autor no identificado", 0, 80),
        "descripcion" => mb_substr(preg_replace('/\s+/u', ' ', $desc), 0, 250),
        "juego" => mb_substr($texto("//div[" . $con("apphub_AppName") . "]"), 0, 100),
        "portada" => $texto('//img[@id="previewImage"]/@src') ?: $texto('//meta[@property="og:image"]/@content'),
        "contenido" => $contenido,
        "appid" => preg_match('#steamcommunity\.com/app/(\d+)#', $html, $m) ? (int) $m[1] : 0,
    ];
}

// Guarda una imagen de Steam en la carpeta indicada; devuelve el nombre o null
function steam_imagen($url, $carpeta, $nombre) {
    $p = parse_url($url);
    $host = strtolower($p["host"] ?? "");
    if (($p["scheme"] ?? "") !== "https" || isset($p["port"]) || isset($p["user"])
        || !preg_match('/(^|\.)(steamusercontent\.com|steamstatic\.com|steamuserimages-a\.akamaihd\.net)$/', $host)) {
        return null;
    }
    try {
        $datos = steam_descargar($url);
    } catch (RuntimeException $e) {
        return null;
    }
    $tipos = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_GIF => "gif", IMAGETYPE_WEBP => "webp"];
    $info = @getimagesizefromstring($datos);
    if (!$info || !isset($tipos[$info[2]])) {
        return null;
    }
    $archivo = $nombre . "." . $tipos[$info[2]];
    return file_put_contents($carpeta . $archivo, $datos) ? $archivo : null;
}

// Busca el id de un juego en la tienda de Steam por nombre exacto
function steam_buscar_juego($nombre) {
    $j = json_decode(steam_descargar("https://store.steampowered.com/api/storesearch/?l=spanish&cc=mx&term=" . rawurlencode($nombre)), true);
    $limpio = fn($t) => mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $t));
    foreach ($j["items"] ?? [] as $i) {
        if ($limpio($i["name"]) === $limpio($nombre)) {
            return (int) $i["id"];
        }
    }
    return 0;
}

// Nombre, genero, plataformas, descripcion y portada desde la tienda
function steam_ficha_juego($appid) {
    $appid = (int) $appid;
    $j = json_decode(steam_descargar("https://store.steampowered.com/api/appdetails?l=spanish&appids=$appid"), true);
    if (empty($j[$appid]["success"])) {
        throw new RuntimeException("Steam no devolvió datos de ese juego.");
    }
    $d = $j[$appid]["data"];
    $sistemas = array_keys(array_filter($d["platforms"] ?? []));
    $plataformas = implode(" / ", array_map(fn($p) => ["windows" => "PC", "mac" => "macOS", "linux" => "Linux"][$p] ?? $p, $sistemas));
    $carpeta = dirname(__DIR__) . "/assets/img/juegos/";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }
    return [
        "nombre" => mb_substr($d["name"] ?? "", 0, 100),
        "plataforma" => mb_substr($plataformas ?: "PC", 0, 100),
        "genero" => mb_substr(implode(" / ", array_column($d["genres"] ?? [], "description")), 0, 100),
        "descripcion" => trim(html_entity_decode(strip_tags($d["short_description"] ?? ""), ENT_QUOTES, "UTF-8")),
        "imagen" => steam_imagen($d["header_image"] ?? "", $carpeta, "steam_$appid") ?? "",
    ];
}

// Rellena solo lo que falta, sin pisar lo que ya escribiste
function steam_completar_juego($pdo, $idJuego, $appid = 0) {
    $s = $pdo->prepare("SELECT * FROM juegos WHERE id_juego = ?");
    $s->execute([$idJuego]);
    $j = $s->fetch(PDO::FETCH_ASSOC);
    if (!$j || ($j["imagen"] && $j["genero"] && $j["genero"] !== "Sin clasificar")) {
        return false;
    }
    $appid = $appid ?: steam_buscar_juego($j["nombre"]);
    if (!$appid) {
        throw new RuntimeException("No encontré \"{$j["nombre"]}\" en Steam. Usa el enlace de su tienda.");
    }
    $f = steam_ficha_juego($appid);
    $sinGenero = !$j["genero"] || $j["genero"] === "Sin clasificar";
    $generica = !$j["descripcion"] || $j["descripcion"] === "Guías de " . $j["nombre"] . ".";
    $pdo->prepare("UPDATE juegos SET plataforma = ?, genero = ?, descripcion = ?, imagen = ? WHERE id_juego = ?")
        ->execute([$sinGenero ? $f["plataforma"] : $j["plataforma"], $sinGenero ? $f["genero"] : $j["genero"],
                   $generica ? $f["descripcion"] : $j["descripcion"], $j["imagen"] ?: $f["imagen"], $idJuego]);
    return true;
}
