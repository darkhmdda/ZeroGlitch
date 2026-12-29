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

$mensaje = "";
$error = "";
$ficha = null;

function yaImportada($pdo, $url) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM guias WHERE contenido LIKE ?");
    $s->execute(['%href="' . $url . '"%']);
    return $s->fetchColumn() > 0;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $campo = fn($n) => trim($_POST[$n] ?? "");
    $url = steam_url_valida($campo("url"));

    try {
        if (!$url) {
            throw new RuntimeException("Pega un enlace como https://steamcommunity.com/sharedfiles/filedetails/?id=123456789");
        }
        if (yaImportada($pdo, $url)) {
            throw new RuntimeException("Esa guía ya está en Zero Glitch.");
        }

        if ($campo("paso") !== "guardar") {
            $ficha = steam_datos(steam_descargar($url)) + ["url" => $url, "resumen" => ""];
        } else {
            $ficha = ["url" => $url, "titulo" => $campo("titulo"), "autor" => $campo("autor"),
                      "descripcion" => $campo("descripcion"), "resumen" => $campo("resumen")];
            $juego = (int) $campo("id_juego");
            $categoria = (int) $campo("id_categoria");

            if (!in_array($juego, array_map("intval", array_column($juegos, "id_juego")), true)
                || !in_array($categoria, array_map("intval", array_column($categorias, "id_categoria")), true)
                || $ficha["titulo"] === "" || $ficha["descripcion"] === "" || $ficha["resumen"] === "") {
                throw new RuntimeException("Completa todos los campos.");
            }

            $contenido = $ficha["resumen"] . "\n<h2>Fuente original</h2>\n<p>Guía de "
                . htmlspecialchars($ficha["autor"]) . ' en Steam: <a href="' . $url . '">ver publicación original</a></p>';

            $pdo->prepare("INSERT INTO guias (id_juego, id_categoria, id_usuario, titulo, tipo, descripcion_corta,
                           contenido, ubicacion, dificultad, imagen, video_url, estado)
                           VALUES (?, ?, ?, ?, 'General', ?, ?, '', 'Media', '', '', ?)")
                ->execute([$juego, $categoria, $id_usuario, mb_substr($ficha["titulo"], 0, 150),
                           mb_substr($ficha["descripcion"], 0, 250), $contenido, $esAdmin ? "aprobada" : "pendiente"]);

            $mensaje = $esAdmin ? "Guía importada y publicada." : "Guía importada. Quedará pendiente de revisión.";
            $ficha = null;
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

include "includes/header.php";
?>
<main class="container">
    <section class="guide-page account-card">
        <h2>Importar guía de Steam</h2>
        <p class="section-text">Traemos el título, el autor y la descripción. El contenido lo escribes tú con tus palabras, y se conserva el enlace al original.</p>

        <?php if ($mensaje): ?><p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>

        <?php if (!$ficha): ?>
        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="url">Enlace de la guía</label>
                <input type="url" id="url" name="url" placeholder="https://steamcommunity.com/sharedfiles/filedetails/?id=..." required></div>
            <button type="submit" class="btn">Traer datos</button>
        </form>
        <?php else: ?>
        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <input type="hidden" name="paso" value="guardar">
            <input type="hidden" name="url" value="<?php echo htmlspecialchars($ficha["url"]); ?>">
            <input type="hidden" name="autor" value="<?php echo htmlspecialchars($ficha["autor"]); ?>">
            <p>Autor original: <strong><?php echo htmlspecialchars($ficha["autor"]); ?></strong></p>
            <div class="form-group"><label for="titulo">Título</label>
                <input type="text" id="titulo" name="titulo" maxlength="150" value="<?php echo htmlspecialchars($ficha["titulo"]); ?>" required></div>
            <div class="form-group"><label for="descripcion">Descripción corta</label>
                <input type="text" id="descripcion" name="descripcion" maxlength="250" value="<?php echo htmlspecialchars($ficha["descripcion"]); ?>" required></div>
            <div class="form-group"><label for="id_juego">Juego</label>
                <select id="id_juego" name="id_juego" required><option value="">Selecciona un juego</option>
                <?php foreach ($juegos as $j): ?><option value="<?php echo $j["id_juego"]; ?>"><?php echo htmlspecialchars($j["nombre"]); ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="id_categoria">Categoría</label>
                <select id="id_categoria" name="id_categoria" required><option value="">Selecciona una categoría</option>
                <?php foreach ($categorias as $c): ?><option value="<?php echo $c["id_categoria"]; ?>"><?php echo htmlspecialchars($c["nombre"]); ?></option><?php endforeach; ?>
                </select></div>
            <div class="form-group"><label for="resumen">Tu resumen o guía</label>
                <textarea id="resumen" name="resumen" required><?php echo htmlspecialchars($ficha["resumen"]); ?></textarea>
                <p class="form-help">Spoilers: &lt;details&gt;&lt;summary&gt;Jefe final&lt;/summary&gt;Texto oculto&lt;/details&gt;</p></div>
            <button type="submit" class="btn">Guardar guía</button>
            <a class="btn secondary-btn" href="importar-guia.php">Cancelar</a>
        </form>
        <?php endif; ?>
    </section>
</main>
<?php include "includes/footer.php"; ?>
