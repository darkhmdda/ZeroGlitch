<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

if (!isset($_SESSION["usuario_id"]) || ($_SESSION["usuario_rol"] ?? "") !== "usuario") {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION["usuario_id"];

$mensaje = "";
$error = "";

$juegos = $pdo->query("SELECT id_juego, nombre FROM juegos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id_juego = $_POST["id_juego"] ?? "";
    $id_categoria = $_POST["id_categoria"] ?? "";
    $titulo = trim($_POST["titulo"] ?? "");
    $tipo = trim($_POST["tipo"] ?? "");
    $desc_corta = trim($_POST["desc_corta"] ?? "");
    $contenido = trim($_POST["contenido"] ?? "");
    $ubicacion = trim($_POST["ubicacion"] ?? "");
    $dificultad = trim($_POST["dificultad"] ?? "");
    $video_url = trim($_POST["video_url"] ?? "");

    if (
        empty($id_juego) ||
        empty($id_categoria) ||
        empty($titulo) ||
        empty($tipo) ||
        empty($desc_corta) ||
        empty($contenido) ||
        empty($dificultad)
    ) {
        $error = "Completa todos los campos obligatorios.";
    } else {
        $imagen = "";
        $estado = "pendiente";

        $sql = "INSERT INTO guias 
        (id_juego, id_categoria, id_usuario, titulo, tipo, descripcion_corta, contenido, ubicacion, dificultad, imagen, video_url, estado)
        VALUES 
        (:id_juego, :id_categoria, :id_usuario, :titulo, :tipo, :desc_corta, :contenido, :ubicacion, :dificultad, :imagen, :video_url, :estado)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":id_juego" => $id_juego,
            ":id_categoria" => $id_categoria,
            ":id_usuario" => $id_usuario,
            ":titulo" => $titulo,
            ":tipo" => $tipo,
            ":desc_corta" => $desc_corta,
            ":contenido" => $contenido,
            ":ubicacion" => $ubicacion,
            ":dificultad" => $dificultad,
            ":imagen" => $imagen,
            ":video_url" => $video_url,
            ":estado" => $estado
        ]);

        $mensaje = "Tu guía fue enviada correctamente. Quedará pendiente de revisión.";
    }
}
?>

<?php include "includes/header.php"; ?>

<main class="container">
    <section class="guide-page account-card">
        <h2>Crear nueva guía</h2>
        <p class="section-text">
            Comparte una guía para ayudar a otros jugadores. Tu guía quedará pendiente hasta que sea revisada.
        </p>

        <?php if (!empty($mensaje)): ?>
            <p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group">
    <label for="id_juego">Juego</label>
    <select name="id_juego" id="id_juego" required>
        <option value="">Selecciona un juego</option>

        <?php foreach ($juegos as $juego): ?>
            <option value="<?php echo $juego["id_juego"]; ?>">
                <?php echo htmlspecialchars($juego["nombre"]); ?>
            </option>
        <?php endforeach; ?>
    </select>

    <p class="form-help">
        ¿No encuentras el juego?
        <a href="proponer-juego.php">Proponer nuevo juego</a>
    </p>
</div>

            <div class="form-group">
                <label for="id_categoria">Categoría</label>
                <select name="id_categoria" id="id_categoria" required>
                    <option value="">Selecciona una categoría</option>

                    <?php foreach ($categorias as $categoria): ?>
                        <option value="<?php echo $categoria["id_categoria"]; ?>">
                            <?php echo htmlspecialchars($categoria["nombre"]); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="titulo">Título de la guía</label>
                <input 
                    type="text" 
                    id="titulo"
                    name="titulo" 
                    placeholder="Ejemplo: Cómo conseguir todos los logros"
                    required
                >
            </div>

            <div class="form-group">
                <label for="tipo">Tipo de guía</label>
                <select name="tipo" id="tipo" required>
                    <option value="">Selecciona un tipo</option>
                    <option value="Logros">Logros</option>
                    <option value="Consejos">Consejos</option>
                    <option value="Coleccionables">Coleccionables</option>
                    <option value="Historia">Historia</option>
                    <option value="Build">Build</option>
                    <option value="General">General</option>
                </select>
            </div>

            <div class="form-group">
                <label for="desc_corta">Descripción corta</label>
                <input 
                    type="text" 
                    id="desc_corta"
                    name="desc_corta" 
                    placeholder="Resumen breve de la guía"
                    required
                >
                <p class="form-help">Esta descripción aparecerá en las tarjetas de guías.</p>
            </div>

            <div class="form-group">
    <label for="contenido">Contenido de la guía</label>
    <textarea 
        id="contenido"
        name="contenido" 
        rows="10"
        placeholder="Escribe aquí la explicación completa de la guía..."
        required
    ></textarea>
<p class="form-help">Para ocultar spoilers: &lt;details&gt;&lt;summary&gt;Jefe final&lt;/summary&gt;&lt;p&gt;Texto oculto&lt;/p&gt;&lt;/details&gt;</p>

    <div class="html-help">
        <p>
            Puedes usar formato básico:
            <code>&lt;h2&gt;</code>,
            <code>&lt;h3&gt;</code>,
            <code>&lt;p&gt;</code>,
            <code>&lt;strong&gt;</code>,
            <code>&lt;ul&gt;</code>,
            <code>&lt;li&gt;</code>
        </p>

        <p class="form-help">
            Ejemplo: &lt;h2&gt;Pasos&lt;/h2&gt; &lt;ul&gt;&lt;li&gt;Paso 1&lt;/li&gt;&lt;/ul&gt;
        </p>
    </div>
</div>

            <div class="form-group">
                <label for="ubicacion">Ubicación dentro del juego</label>
                <input 
                    type="text" 
                    id="ubicacion"
                    name="ubicacion" 
                    placeholder="Ejemplo: Capítulo 2, Zona inicial, DLC, etc."
                >
            </div>

            <div class="form-group">
                <label for="dificultad">Dificultad</label>
                <select name="dificultad" id="dificultad" required>
                    <option value="">Selecciona una dificultad</option>
                    <option value="Fácil">Fácil</option>
                    <option value="Media">Media</option>
                    <option value="Difícil">Difícil</option>
                </select>
            </div>

            <div class="form-group">
                <label for="video_url">Video de apoyo</label>
                <input 
                    type="url" 
                    id="video_url"
                    name="video_url" 
                    placeholder="Opcional: enlace de YouTube"
                >
            </div>

            <button type="submit" class="btn">Enviar guía</button>
        </form>
    </section>
</main>

<?php include "includes/footer.php"; ?>