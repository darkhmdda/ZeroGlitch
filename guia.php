<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
require_once "includes/html_seguro.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$id) {
    include "includes/header.php";
    echo "<main class='container'><p>Guía no válida.</p></main>";
    include "includes/footer.php";
    exit;
}

$id_logueado = null;

if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin") {
    $id_logueado = $_SESSION["admin_id"];
} elseif (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario") {
    $id_logueado = $_SESSION["usuario_id"];
}

// Obtener datos de la guía, solo si está aprobada
$sql = "
    SELECT 
        guias.*,
        juegos.id_juego,
        juegos.nombre AS juego,
        categorias.nombre AS categoria,
        autores.id_usuario AS id_autor,
        autores.nombre AS autor_nombre,
        autores.usuario AS autor_usuario,
        autores.foto_perfil AS autor_foto
    FROM guias
    INNER JOIN juegos ON guias.id_juego = juegos.id_juego
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    LEFT JOIN usuarios autores ON guias.id_usuario = autores.id_usuario
    WHERE guias.id_guia = :id
    AND guias.estado = 'aprobada'
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "id" => $id
]);

$guia = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$guia) {
    include "includes/header.php";
    echo "<main class='container'><p>Guía no encontrada o todavía no aprobada.</p></main>";
    include "includes/footer.php";
    exit;
}

// Obtener tags de la guía
$sqlTags = "
    SELECT tags.nombre
    FROM guia_tags
    INNER JOIN tags ON guia_tags.id_tag = tags.id_tag
    WHERE guia_tags.id_guia = :id
    ORDER BY tags.nombre ASC
";

$stmtTags = $pdo->prepare($sqlTags);
$stmtTags->execute([
    "id" => $id
]);

$tags = $stmtTags->fetchAll(PDO::FETCH_ASSOC);

// Conteo de likes
$sqlLikes = "
    SELECT COUNT(*)
    FROM guia_reacciones
    WHERE id_guia = :id_guia
    AND tipo = 'like'
";

$stmtLikes = $pdo->prepare($sqlLikes);
$stmtLikes->execute([
    "id_guia" => $id
]);

$totalLikes = $stmtLikes->fetchColumn();

// Conteo de dislikes
$sqlDislikes = "
    SELECT COUNT(*)
    FROM guia_reacciones
    WHERE id_guia = :id_guia
    AND tipo = 'dislike'
";

$stmtDislikes = $pdo->prepare($sqlDislikes);
$stmtDislikes->execute([
    "id_guia" => $id
]);

$totalDislikes = $stmtDislikes->fetchColumn();

// Conteo de favoritos
$sqlFavoritos = "
    SELECT COUNT(*)
    FROM guia_favoritos
    WHERE id_guia = :id_guia
";

$stmtFavoritos = $pdo->prepare($sqlFavoritos);
$stmtFavoritos->execute([
    "id_guia" => $id
]);

$totalFavoritos = $stmtFavoritos->fetchColumn();

$miReaccion = null;
$esFavorito = false;

if ($id_logueado) {
    $sqlMiReaccion = "
        SELECT tipo
        FROM guia_reacciones
        WHERE id_guia = :id_guia
        AND id_usuario = :id_usuario
        LIMIT 1
    ";

    $stmtMiReaccion = $pdo->prepare($sqlMiReaccion);
    $stmtMiReaccion->execute([
        "id_guia" => $id,
        "id_usuario" => $id_logueado
    ]);

    $miReaccion = $stmtMiReaccion->fetchColumn();

    $sqlMiFavorito = "
        SELECT COUNT(*)
        FROM guia_favoritos
        WHERE id_guia = :id_guia
        AND id_usuario = :id_usuario
    ";

    $stmtMiFavorito = $pdo->prepare($sqlMiFavorito);
    $stmtMiFavorito->execute([
        "id_guia" => $id,
        "id_usuario" => $id_logueado
    ]);

    $esFavorito = $stmtMiFavorito->fetchColumn() > 0;
}

// Convertir URL de YouTube a formato embed
function obtenerYoutubeEmbed($url) {
    if (empty($url)) {
        return null;
    }

    $patrones = [
        '/youtube\.com\/watch\?v=([a-zA-Z0-9_-]{11})/',
        '/youtu\.be\/([a-zA-Z0-9_-]{11})/',
        '/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/',
        '/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/'
    ];

    foreach ($patrones as $patron) {
        if (preg_match($patron, $url, $coincidencias)) {
            return "https://www.youtube.com/embed/" . $coincidencias[1];
        }
    }

    return null;
}

$videoEmbed = obtenerYoutubeEmbed($guia["video_url"] ?? "");

$fotoAutor = $guia["autor_foto"] ?? "";

if (empty($fotoAutor)) {
    $fotoAutor = "default-avatar.png";
}

$rutaFotoAutor = "assets/img/perfiles/" . $fotoAutor;

if (!file_exists($rutaFotoAutor)) {
    $rutaFotoAutor = "assets/img/perfiles/default-avatar.png";
}

include "includes/header.php";
?>

<main class="container">

    <article class="guide-page">

        <?php
            $rutaImagenGuia = "assets/img/guias/" . $guia["imagen"];
        ?>

        <?php if (!empty($guia["imagen"]) && file_exists($rutaImagenGuia)): ?>
            <img 
                class="guide-main-img" 
                src="<?php echo htmlspecialchars($rutaImagenGuia); ?>" 
                alt="<?php echo htmlspecialchars($guia["titulo"]); ?>"
            >
        <?php endif; ?>

        <h2><?php echo htmlspecialchars($guia["titulo"]); ?></h2>

        <div class="guide-info-grid">

            <div class="guide-info-item">
                <span class="guide-info-label">Juego</span>
                <a class="guide-info-value game-title-link" href="juego.php?id=<?php echo $guia["id_juego"]; ?>">
                    <?php echo htmlspecialchars($guia["juego"]); ?>
                </a>
            </div>

            <div class="guide-info-item">
                <span class="guide-info-label">Categoría</span>
                <span class="guide-info-value">
                    <?php echo htmlspecialchars($guia["categoria"]); ?>
                </span>
            </div>

            <div class="guide-info-item">
                <span class="guide-info-label">Dificultad</span>

                <?php
                    $dificultad = $guia["dificultad"] ?? "";
                    $claseDificultad = "difficulty-unknown";

                    if ($dificultad === "Fácil") {
                        $claseDificultad = "difficulty-easy";
                    } elseif ($dificultad === "Media") {
                        $claseDificultad = "difficulty-medium";
                    } elseif ($dificultad === "Alta" || $dificultad === "Difícil") {
                        $claseDificultad = "difficulty-hard";
                    }
                ?>

                <span class="difficulty-badge <?php echo $claseDificultad; ?>">
                    <?php echo !empty($dificultad) ? htmlspecialchars($dificultad) : "No definida"; ?>
                </span>
            </div>

            <?php if (!empty($guia["tipo"])): ?>
                <div class="guide-info-item">
                    <span class="guide-info-label">Tipo</span>
                    <span class="guide-info-value">
                        <?php echo htmlspecialchars($guia["tipo"]); ?>
                    </span>
                </div>
            <?php endif; ?>

            <?php if (!empty($guia["ubicacion"])): ?>
                <div class="guide-info-item">
                    <span class="guide-info-label">Ubicación</span>
                    <span class="guide-info-value">
                        <?php echo htmlspecialchars($guia["ubicacion"]); ?>
                    </span>
                </div>
            <?php endif; ?>

        </div>

        <section class="guide-author-box">

            <?php if (!empty($guia["id_autor"])): ?>

                <img 
                    class="guide-author-avatar" 
                    src="<?php echo htmlspecialchars($rutaFotoAutor); ?>" 
                    alt="Foto de <?php echo htmlspecialchars($guia["autor_usuario"]); ?>"
                >

                <div>
                    <span class="guide-info-label">Autor de la guía</span>

                    <a class="guide-author-name" href="usuario.php?id=<?php echo $guia["id_autor"]; ?>">
                        <?php echo htmlspecialchars($guia["autor_nombre"]); ?>
                    </a>

                    <p class="profile-username">
                        @<?php echo htmlspecialchars($guia["autor_usuario"]); ?>
                    </p>
                </div>

            <?php else: ?>

                <div>
                    <span class="guide-info-label">Autor de la guía</span>
                    <p class="section-text">Autor no registrado.</p>
                </div>

            <?php endif; ?>

        </section>

        <section class="guide-actions-box">

            <div class="guide-action-stats">

                <span>
                    👍 <?php echo $totalLikes; ?>
                </span>

                <span>
                    👎 <?php echo $totalDislikes; ?>
                </span>

                <span>
                    ⭐ <?php echo $totalFavoritos; ?>
                </span>

            </div>

            <div class="guide-action-buttons">

                <?php if ($id_logueado): ?>

                    <a 
                        class="btn <?php echo $miReaccion === 'like' ? 'active-action-btn' : 'secondary-btn'; ?>" 
                        href="reaccion-guia.php?id=<?php echo $guia["id_guia"]; ?>&tipo=like&csrf=<?php echo csrf_token(); ?>"
                    >
                        Me gusta
                    </a>

                    <a 
                        class="btn <?php echo $miReaccion === 'dislike' ? 'active-action-btn' : 'secondary-btn'; ?>" 
                        href="reaccion-guia.php?id=<?php echo $guia["id_guia"]; ?>&tipo=dislike&csrf=<?php echo csrf_token(); ?>"
                    >
                        No me gusta
                    </a>

                    <a 
                        class="btn <?php echo $esFavorito ? 'active-action-btn' : 'secondary-btn'; ?>" 
                        href="favorito-guia.php?id=<?php echo $guia["id_guia"]; ?>&csrf=<?php echo csrf_token(); ?>"
                    >
                        <?php echo $esFavorito ? "Quitar favorito" : "Añadir a favoritos"; ?>
                    </a>

                <?php else: ?>

                    <a class="btn" href="login.php">
                        Inicia sesión para reaccionar
                    </a>

                <?php endif; ?>

                <button class="btn secondary-btn" type="button" onclick="copiarEnlaceGuia()">
                    Compartir
                </button>

            </div>

            <p id="share-message" class="share-message"></p>

        </section>

        <?php if (count($tags) > 0): ?>
            <div class="guide-tags">
                <?php foreach ($tags as $tag): ?>
                    <span class="guide-tag">
                        <?php echo htmlspecialchars($tag["nombre"]); ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="guide-content">
            <?php echo htmlSeguro($guia["contenido"]); ?>
        </div>

        <?php if (enlace_valido($guia["video_url"] ?? "")): ?>

            <?php if ($videoEmbed): ?>
                <section class="guide-video">
                    <h3>Video relacionado</h3>

                    <div class="video-wrapper">
                        <iframe 
                            src="<?php echo htmlspecialchars($videoEmbed); ?>" 
                            title="Video relacionado"
                            allowfullscreen>
                        </iframe>
                    </div>
                </section>
            <?php else: ?>
                <a 
                    class="btn" 
                    href="<?php echo htmlspecialchars($guia["video_url"]); ?>" 
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    Ver video relacionado
                </a>
            <?php endif; ?>

        <?php endif; ?>

        <a class="btn secondary-btn" href="juego.php?id=<?php echo $guia["id_juego"]; ?>">
            Volver al juego
        </a>

        <a class="btn secondary-btn" href="guias.php">
            Volver a guías
        </a>

        <?php include "includes/comentarios.php"; ?>

    </article>

</main>

<script>
function copiarEnlaceGuia() {
    const mensaje = document.getElementById("share-message");
    const enlace = window.location.href;

    if (navigator.clipboard && window.isSecureContext) {
        navigator.clipboard.writeText(enlace)
            .then(function() {
                mensaje.textContent = "Enlace copiado al portapapeles.";
            })
            .catch(function() {
                copiarConMetodoAlternativo(enlace, mensaje);
            });
    } else {
        copiarConMetodoAlternativo(enlace, mensaje);
    }
}

function copiarConMetodoAlternativo(enlace, mensaje) {
    const campoTemporal = document.createElement("textarea");

    campoTemporal.value = enlace;
    campoTemporal.style.position = "fixed";
    campoTemporal.style.left = "-9999px";
    campoTemporal.style.top = "-9999px";

    document.body.appendChild(campoTemporal);
    campoTemporal.focus();
    campoTemporal.select();

    try {
        document.execCommand("copy");
        mensaje.textContent = "Enlace copiado al portapapeles.";
    } catch (error) {
        mensaje.textContent = "No se pudo copiar el enlace.";
    }

    document.body.removeChild(campoTemporal);
}
</script>

<?php include "includes/footer.php"; ?>
