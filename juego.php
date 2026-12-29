<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
include "includes/header.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$busqueda = trim($_GET['q'] ?? '');

if (!$id) {
    echo "<main class='container'><p>Juego no válido.</p></main>";
    include "includes/footer.php";
    exit;
}

// Obtener datos del juego
$sqlJuego = "SELECT * FROM juegos WHERE id_juego = :id";
$stmtJuego = $pdo->prepare($sqlJuego);
$stmtJuego->execute(['id' => $id]);
$juego = $stmtJuego->fetch(PDO::FETCH_ASSOC);

if (!$juego) {
    echo "<main class='container'><p>Juego no encontrado.</p></main>";
    include "includes/footer.php";
    exit;
}

// Obtener guías aprobadas del juego con búsqueda opcional y tags
$sqlGuias = "
    SELECT DISTINCT
        guias.id_guia,
        guias.titulo,
        guias.descripcion_corta,
        guias.dificultad,
        guias.tipo,
        guias.imagen,
        guias.fecha_creacion,
        categorias.nombre AS categoria,
        GROUP_CONCAT(tags.nombre ORDER BY tags.nombre ASC SEPARATOR ', ') AS tags
    FROM guias
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    LEFT JOIN guia_tags ON guias.id_guia = guia_tags.id_guia
    LEFT JOIN tags ON guia_tags.id_tag = tags.id_tag
    WHERE guias.id_juego = :id
    AND guias.estado = 'aprobada'
";

$params = ['id' => $id];

if ($busqueda !== '') {
    $sqlGuias .= "
        AND (
            guias.titulo LIKE :busqueda OR
            guias.descripcion_corta LIKE :busqueda OR
            guias.contenido LIKE :busqueda OR
            guias.ubicacion LIKE :busqueda OR
            guias.tipo LIKE :busqueda OR
            guias.dificultad LIKE :busqueda OR
            categorias.nombre LIKE :busqueda OR
            tags.nombre LIKE :busqueda
        )
    ";

    $params['busqueda'] = '%' . $busqueda . '%';
}

$sqlGuias .= "
    GROUP BY 
        guias.id_guia,
        guias.titulo,
        guias.descripcion_corta,
        guias.dificultad,
        guias.tipo,
        guias.imagen,
        guias.fecha_creacion,
        categorias.nombre
    ORDER BY guias.fecha_creacion DESC
";

$stmtGuias = $pdo->prepare($sqlGuias);
$stmtGuias->execute($params);
$guias = $stmtGuias->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="container">

    <section class="game-hero">

        <?php
            $rutaImagenJuego = "assets/img/juegos/" . $juego["imagen"];
        ?>

        <?php if (!empty($juego["imagen"]) && file_exists($rutaImagenJuego)): ?>
            <img 
                class="game-hero-cover" 
                src="<?php echo htmlspecialchars($rutaImagenJuego); ?>" 
                alt="<?php echo htmlspecialchars($juego["nombre"]); ?>"
            >
        <?php else: ?>
            <div class="game-hero-cover placeholder-img">Sin imagen</div>
        <?php endif; ?>

        <div class="game-hero-info">
            <h2><?php echo htmlspecialchars($juego['nombre']); ?></h2>

            <p><strong>Plataforma:</strong> <?php echo htmlspecialchars($juego['plataforma']); ?></p>
            <p><strong>Género:</strong> <?php echo htmlspecialchars($juego['genero']); ?></p>
            <p><?php echo htmlspecialchars($juego['descripcion']); ?></p>
        </div>

    </section>

    <section class="section">
        <h2>Guías de <?php echo htmlspecialchars($juego['nombre']); ?></h2>

        <p class="section-text">
            Busca guías, logros, mapas, habilidades, estrategias, ubicaciones o etiquetas dentro de este juego.
        </p>

        <form action="juego.php" method="GET" class="search-box">
            <input type="hidden" name="id" value="<?php echo $juego['id_juego']; ?>">

            <input 
                type="text" 
                name="q" 
                placeholder="Buscar dentro de <?php echo htmlspecialchars($juego['nombre']); ?>..."
                value="<?php echo htmlspecialchars($busqueda); ?>"
            >

            <button type="submit">Buscar</button>
        </form>

        <?php if ($busqueda !== ''): ?>
            <p class="section-text">
                Resultados para: <strong><?php echo htmlspecialchars($busqueda); ?></strong>
            </p>

            <div class="clear-area">
                <a class="clear-btn" href="juego.php?id=<?php echo $juego['id_juego']; ?>">
                    Limpiar búsqueda
                </a>
            </div>
        <?php endif; ?>

        <?php if (count($guias) > 0): ?>

            <div class="cards">
                <?php foreach ($guias as $guia): ?>
                    <div class="card">

                        <?php
                            $rutaImagenGuia = "assets/img/guias/" . $guia["imagen"];
                        ?>

                        <?php if (!empty($guia["imagen"]) && file_exists($rutaImagenGuia)): ?>
                            <img 
                                class="guide-card-img" 
                                src="<?php echo htmlspecialchars($rutaImagenGuia); ?>" 
                                alt="<?php echo htmlspecialchars($guia["titulo"]); ?>"
                            >
                        <?php else: ?>
                            <div class="guide-card-img placeholder-img">
                                Sin imagen
                            </div>
                        <?php endif; ?>

                        <h3><?php echo htmlspecialchars($guia['titulo']); ?></h3>

                        <p class="card-meta">
                            <?php echo htmlspecialchars($guia['categoria']); ?> |
                            Dificultad:

                            <?php
                                $dificultad = $guia['dificultad'] ?? '';
                                $claseDificultad = 'difficulty-unknown';

                                if ($dificultad === 'Fácil') {
                                    $claseDificultad = 'difficulty-easy';
                                } elseif ($dificultad === 'Media') {
                                    $claseDificultad = 'difficulty-medium';
                                } elseif ($dificultad === 'Alta' || $dificultad === 'Difícil') {
                                    $claseDificultad = 'difficulty-hard';
                                }
                            ?>

                            <span class="difficulty-badge <?php echo $claseDificultad; ?>">
                                <?php echo !empty($dificultad) ? htmlspecialchars($dificultad) : "No definida"; ?>
                            </span>
                        </p>

                        <p><?php echo htmlspecialchars($guia['descripcion_corta']); ?></p>

                        <?php if (!empty($guia["tags"])): ?>
                            <div class="tags">
                                <?php foreach (explode(", ", $guia["tags"]) as $tag): ?>
                                    <span class="tag">
                                        <?php echo htmlspecialchars($tag); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a class="btn" href="guia.php?id=<?php echo $guia['id_guia']; ?>">
                            Ver guía
                        </a>

                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <?php if ($busqueda !== ''): ?>
                <p class="section-text">
                    No se encontraron guías aprobadas para esta búsqueda.
                </p>
            <?php else: ?>
                <p class="section-text">
                    Todavía no hay guías aprobadas para este juego.
                </p>
            <?php endif; ?>

        <?php endif; ?>

        <a class="btn secondary-btn" href="juegos.php">Volver a juegos</a>
    </section>

    <?php
        if (zg_usuario()) {
            require_once "includes/progreso-juegos.php";
            $mio = zg_progreso_juegos($pdo, zg_usuario(), $id);
            if ($mio) {
                echo '<section class="section"><h2>Tu progreso</h2>';
                zg_barras_progreso($mio);
                echo '</section>';
            }
        }
    ?>

</main>

<?php include "includes/footer.php"; ?>