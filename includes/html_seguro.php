<?php

function urlSegura($url) {
    $url = trim($url);

    if ($url === "") {
        return false;
    }

    $urlMinuscula = strtolower($url);

    if (str_starts_with($urlMinuscula, "javascript:")) {
        return false;
    }

    if (str_starts_with($urlMinuscula, "data:")) {
        return false;
    }

    if (str_starts_with($urlMinuscula, "http://") || str_starts_with($urlMinuscula, "https://")) {
        return true;
    }

    if (str_starts_with($urlMinuscula, "assets/img/guias/")) {
        return true;
    }

    return false;
}

function limpiarNodosHtml($nodos, $documentoSalida, $destino) {
    $etiquetasPermitidas = [
        "h2",
        "h3",
        "p",
        "strong",
        "em",
        "ul",
        "ol",
        "li",
        "blockquote",
        "a",
        "br",
        "img",
        "details",
        "summary",
        "table",
        "tr",
        "th",
        "td"
    ];

    foreach ($nodos as $nodo) {
        if ($nodo->nodeType === XML_TEXT_NODE) {
            $destino->appendChild(
                $documentoSalida->createTextNode($nodo->nodeValue)
            );
        }

        if ($nodo->nodeType === XML_ELEMENT_NODE) {
            $etiqueta = strtolower($nodo->nodeName);

            if (!in_array($etiqueta, $etiquetasPermitidas, true)) {
                limpiarNodosHtml($nodo->childNodes, $documentoSalida, $destino);
                continue;
            }

            if ($etiqueta === "br") {
                $destino->appendChild($documentoSalida->createElement("br"));
                continue;
            }

            if ($etiqueta === "img") {
                $src = $nodo->getAttribute("src");

                if (!urlSegura($src)) {
                    continue;
                }

                // Omite imagenes locales que no existen para no mostrarlas rotas
                $raiz = dirname(__DIR__) . "/";
                if (str_starts_with(strtolower($src), "assets/")
                    && !is_file($raiz . $src) && !is_file($raiz . rawurldecode($src))) {
                    continue;
                }

                $nuevoNodo = $documentoSalida->createElement("img");
                $nuevoNodo->setAttribute("src", $src);
                $nuevoNodo->setAttribute("alt", htmlspecialchars($nodo->getAttribute("alt")));
                $nuevoNodo->setAttribute("loading", "lazy");

                $destino->appendChild($nuevoNodo);
                continue;
            }

            $nuevoNodo = $documentoSalida->createElement($etiqueta);

            if ($etiqueta === "a") {
                $href = $nodo->getAttribute("href");

                if (urlSegura($href)) {
                    $nuevoNodo->setAttribute("href", $href);
                    $nuevoNodo->setAttribute("target", "_blank");
                    $nuevoNodo->setAttribute("rel", "noopener noreferrer");
                }
            }

            limpiarNodosHtml($nodo->childNodes, $documentoSalida, $nuevoNodo);
            $destino->appendChild($nuevoNodo);
        }
    }
}

function htmlSeguro($html) {
    $html = trim($html);

    if ($html === "") {
        return "";
    }

    libxml_use_internal_errors(true);

    $documentoEntrada = new DOMDocument("1.0", "UTF-8");

    $htmlPreparado = '<?xml encoding="UTF-8"><div>' . $html . '</div>';

    $documentoEntrada->loadHTML(
        $htmlPreparado,
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
    );

    libxml_clear_errors();

    $contenedor = $documentoEntrada->getElementsByTagName("div")->item(0);

    $documentoSalida = new DOMDocument("1.0", "UTF-8");
    $fragmento = $documentoSalida->createDocumentFragment();

    if ($contenedor) {
        limpiarNodosHtml($contenedor->childNodes, $documentoSalida, $fragmento);
    }

    $htmlLimpio = "";

    foreach ($fragmento->childNodes as $nodoLimpio) {
        $htmlLimpio .= $documentoSalida->saveHTML($nodoLimpio);
    }

    return $htmlLimpio;
}
?>