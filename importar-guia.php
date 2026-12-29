<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
require_once "includes/steam.php";

$esAdmin = isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin";
$id_usuario = $esAdmin ? $_SESSION["admin_id"]
    : (($_SESSION["usuario_rol"] ?? "") === "usuario" ? ($_SESSION["usuario_id"] ?? null) : null);

if (!$id_usuario) {
    header("Location: login.php");
    exit;
}

$juegos = $pdo->query("SELECT id_juego, nombre FROM juegos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

function importarGuia($pdo, $enlace, $idJuego, $idCategoria, $idUsuario, $esAdmin) {
    $url = steam_url_valida($enlace);
    if (!$url) {
        throw new RuntimeException("No es un enlace de guía de Steam.");
    }
    $s = $pdo->prepare("SELECT COUNT(*) FROM guias WHERE contenido LIKE ?");
    $s->execute(['%href="' . $url . '"%']);
    if ($s->fetchColumn() > 0) {
        throw new RuntimeException("Esa guía ya está en Zero Glitch.");
    }

    $g = steam_datos(steam_descargar($url));

    // Juego: el elegido, o el que dice Steam
    if (!$idJuego) {
        if ($g["juego"] === "") {
            throw new RuntimeException("No detecté el juego. Elígelo en la lista.");
        }
        $s = $pdo->prepare("SELECT id_juego FROM juegos WHERE LOWER(nombre) = LOWER(?) LIMIT 1");
        $s->execute([$g["juego"]]);
        $idJuego = (int) $s->fetchColumn();
        if (!$idJuego) {
            if (!$esAdmin) {
                throw new RuntimeException("El juego \"{$g["juego"]}\" no está en la lista. Elige uno o propón el juego.");
            }
            $pdo->prepare("INSERT INTO juegos (nombre, plataforma, genero, descripcion, imagen) VALUES (?, 'PC', 'Sin clasificar', ?, '')")
                ->execute([$g["juego"], "Guías de " . $g["juego"] . "."]);
            $idJuego = (int) $pdo->lastInsertId();
        }
    }
    if (!$idCategoria) {
        $nombre = preg_match('/logro|achievement|conquista|100\s*%/iu', $g["titulo"]) ? "Logros" : "Estrategias";
        $s = $pdo->prepare("SELECT id_categoria FROM categorias WHERE nombre = ? LIMIT 1");
        $s->execute([$nombre]);
        $idCategoria = (int) ($s->fetchColumn() ?: $pdo->query("SELECT MIN(id_categoria) FROM categorias")->fetchColumn());
    }

    if ($esAdmin) {
        try {
            steam_completar_juego($pdo, $idJuego, $g["appid"]);
        } catch (RuntimeException $e) {
            error_log("Datos del juego: " . $e->getMessage());
        }
    }

    // Guardar las imagenes en el proyecto para no depender de Steam
    parse_str(parse_url($url, PHP_URL_QUERY), $q);
    $carpeta = __DIR__ . "/assets/img/guias/";
    if (!is_dir($carpeta)) {
        mkdir($carpeta, 0755, true);
    }
    $n = 0;
    $fallidas = 0;
    $contenido = preg_replace_callback('/<img src="([^"]+)"/', function ($m) use ($carpeta, $q, &$n, &$fallidas) {
        $archivo = ++$n <= 200 ? steam_imagen(htmlspecialchars_decode($m[1]), $carpeta, "steam_{$q["id"]}_$n") : null;
        if (!$archivo) {
            $fallidas++;
            return $m[0];
        }
        return '<img src="assets/img/guias/' . $archivo . '"';
    }, $g["contenido"]);
    $portada = $g["portada"] ? steam_imagen($g["portada"], $carpeta, "steam_{$q["id"]}_portada") : null;

    $contenido .= "<h2>Fuente original</h2>\n<p>Guía de " . htmlspecialchars($g["autor"])
        . ' en Steam: <a href="' . $url . '">ver publicación original</a></p>';

    // Las guias largas no caben en TEXT (64 KB)
    $col = $pdo->query("SHOW COLUMNS FROM guias LIKE 'contenido'")->fetch(PDO::FETCH_ASSOC);
    if (strtolower($col["Type"]) === "text") {
        $pdo->exec("ALTER TABLE guias MODIFY contenido MEDIUMTEXT NOT NULL");
    }

    $pdo->prepare("INSERT INTO guias (id_juego, id_categoria, id_usuario, titulo, tipo, descripcion_corta,
                   contenido, ubicacion, dificultad, imagen, video_url, estado)
                   VALUES (?, ?, ?, ?, 'General', ?, ?, '', 'Media', ?, '', ?)")
        ->execute([$idJuego, $idCategoria, $idUsuario, $g["titulo"], $g["descripcion"], $contenido,
                   $portada ?? "", $esAdmin ? "aprobada" : "pendiente"]);

    return ["id" => $pdo->lastInsertId(), "titulo" => $g["titulo"], "imagenes" => $n - $fallidas, "fallidas" => $fallidas];
}

$resultados = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    set_time_limit(0);
    $enlaces = array_slice(array_unique(preg_split('/\s+/', trim($_POST["enlaces"] ?? ""), -1, PREG_SPLIT_NO_EMPTY)), 0, 10);
    $juego = (int) ($_POST["id_juego"] ?? 0);
    $categoria = (int) ($_POST["id_categoria"] ?? 0);

    if ($juego && !in_array($juego, array_map("intval", array_column($juegos, "id_juego")), true)) {
        $juego = 0;
    }
    if ($categoria && !in_array($categoria, array_map("intval", array_column($categorias, "id_categoria")), true)) {
        $categoria = 0;
    }

    foreach ($enlaces as $enlace) {
        try {
            $resultados[] = ["ok" => true] + importarGuia($pdo, $enlace, $juego, $categoria, $id_usuario, $esAdmin);
        } catch (RuntimeException $e) {
            $resultados[] = ["ok" => false, "enlace" => $enlace, "error" => $e->getMessage()];
        }
    }
}

include "includes/header.php";
?>
<main class="container">
    <section class="guide-page account-card">
        <h2>Importar guías de Steam</h2>
        <p class="section-text">Pega uno o varios enlaces (uno por línea, máximo 10). Se importan el contenido, las imágenes y el crédito del autor. Puede tardar un poco.</p>

        <?php foreach ($resultados as $r): ?>
            <?php if ($r["ok"]): ?>
                <p class="admin-message">
                    <?php echo htmlspecialchars($r["titulo"]); ?>:
                    <?php echo $esAdmin ? "publicada" : "pendiente de revisión"; ?>,
                    <?php echo $r["imagenes"]; ?> imágenes guardadas<?php echo $r["fallidas"] ? ", " . $r["fallidas"] . " no se pudieron descargar" : ""; ?>.
                    <?php if ($esAdmin): ?><a href="guia.php?id=<?php echo (int) $r["id"]; ?>">Ver guía</a><?php endif; ?>
                </p>
            <?php else: ?>
                <p class="error-message"><?php echo htmlspecialchars($r["enlace"] . " — " . $r["error"]); ?></p>
            <?php endif; ?>
        <?php endforeach; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="enlaces">Enlaces</label>
                <textarea id="enlaces" name="enlaces" rows="4" style="min-height:120px" placeholder="https://steamcommunity.com/sharedfiles/filedetails/?id=..." required></textarea></div>
            <div class="form-group"><label for="id_juego">Juego</label>
                <select id="id_juego" name="id_juego"><option value="">Detectar automáticamente</option>
                <?php foreach ($juegos as $j): ?><option value="<?php echo $j["id_juego"]; ?>"><?php echo htmlspecialchars($j["nombre"]); ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="id_categoria">Categoría</label>
                <select id="id_categoria" name="id_categoria"><option value="">Detectar automáticamente</option>
                <?php foreach ($categorias as $c): ?><option value="<?php echo $c["id_categoria"]; ?>"><?php echo htmlspecialchars($c["nombre"]); ?></option><?php endforeach; ?>
                </select></div>
            <button type="submit" class="btn">Importar</button>
        </form>
    </section>
</main>
<?php include "includes/footer.php"; ?>
