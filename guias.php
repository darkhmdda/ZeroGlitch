<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
include "includes/header.php";

$idCategoria = filter_input(INPUT_GET, "categoria", FILTER_VALIDATE_INT);
$categoriaActual = null;
$params = [];

if ($idCategoria) {
    $sqlCategoria = "SELECT * FROM categorias WHERE id_categoria = :id_categoria";
    $stmtCategoria = $pdo->prepare($sqlCategoria);
    $stmtCategoria->execute([
        "id_categoria" => $idCategoria
    ]);

    $categoriaActual = $stmtCategoria->fetch(PDO::FETCH_ASSOC);

    if (!$categoriaActual) {
        $idCategoria = null;
    }
}

$sql = "
    SELECT 
        guias.id_guia,
        guias.titulo,
        guias.descripcion_corta,
        guias.dificultad,
        guias.imagen,
        guias.fecha_creacion,
        juegos.nombre AS juego,
        categorias.nombre AS categoria,
        GROUP_CONCAT(tags.nombre ORDER BY tags.nombre ASC SEPARATOR ', ') AS tags
    FROM guias
    INNER JOIN juegos ON guias.id_juego = juegos.id_juego
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    LEFT JOIN guia_tags ON guias.id_guia = guia_tags.id_guia
    LEFT JOIN tags ON guia_tags.id_tag = tags.id_tag
    WHERE guias.estado = 'aprobada'
";

if ($idCategoria) {
    $sql .= " AND guias.id_categoria = :id_categoria ";
    $params["id_categoria"] = $idCategoria;
}

$idJuego = filter_input(INPUT_GET, "juego", FILTER_VALIDATE_INT) ?: 0;
$filtroDificultad = is_string($_GET["dificultad"] ?? null) ? $_GET["dificultad"] : "";

if ($idJuego) {
    $sql .= " AND guias.id_juego = :id_juego ";
    $params["id_juego"] = $idJuego;
}
if ($filtroDificultad !== "") {
    $sql .= " AND guias.dificultad = :dificultad ";
    $params["dificultad"] = $filtroDificultad;
}

$sql .= "
    GROUP BY 
        guias.id_guia,
        guias.titulo,
        guias.descripcion_corta,
        guias.dificultad,
        guias.imagen,
        guias.fecha_creacion,
        juegos.nombre,
        categorias.nombre
    ORDER BY guias.fecha_creacion DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$guias = $stmt->fetchAll(PDO::FETCH_ASSOC);

$porPagina = 12;
$total = count($guias);
$paginas = max(1, (int) ceil($total / $porPagina));
$pagina = max(1, min($paginas, (int) ($_GET["pagina"] ?? 1)));
$guias = array_slice($guias, ($pagina - 1) * $porPagina, $porPagina);

$listaJuegos = $pdo->query("SELECT id_juego, nombre FROM juegos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$listaCategorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$listaDificultades = $pdo->query("SELECT DISTINCT dificultad FROM guias WHERE estado = 'aprobada' AND dificultad <> '' ORDER BY dificultad")->fetchAll(PDO::FETCH_COLUMN);
?>

<main class="container">

    <section class="section">
        <h2>
            <?php echo $categoriaActual ? "Guías de " . htmlspecialchars($categoriaActual["nombre"]) : "Guías disponibles"; ?>
        </h2>

        <p class="section-text">
            <?php if ($categoriaActual): ?>
                <?php echo htmlspecialchars($categoriaActual["descripcion"]); ?>
            <?php else: ?>
                Consulta información rápida sobre progreso, logros, mapas, habilidades y estrategias.
            <?php endif; ?>
        </p>

        <?php if ($categoriaActual): ?>
            <a class="clear-btn" href="guias.php">
                Ver todas las guías
            </a>
        <?php endif; ?>

        <form method="GET" class="filters">
            <select name="juego" aria-label="Juego"><option value="">Todos los juegos</option>
            <?php foreach ($listaJuegos as $j): ?><option value="<?php echo $j["id_juego"]; ?>" <?php echo $idJuego == $j["id_juego"] ? "selected" : ""; ?>><?php echo htmlspecialchars($j["nombre"]); ?></option><?php endforeach; ?>
            </select>
            <select name="categoria" aria-label="Categoría"><option value="">Todas las categorías</option>
            <?php foreach ($listaCategorias as $c): ?><option value="<?php echo $c["id_categoria"]; ?>" <?php echo $idCategoria == $c["id_categoria"] ? "selected" : ""; ?>><?php echo htmlspecialchars($c["nombre"]); ?></option><?php endforeach; ?>
            </select>
            <select name="dificultad" aria-label="Dificultad"><option value="">Cualquier dificultad</option>
            <?php foreach ($listaDificultades as $d): ?><option <?php echo $filtroDificultad === $d ? "selected" : ""; ?>><?php echo htmlspecialchars($d); ?></option><?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Filtrar</button>
            <a class="btn secondary-btn" href="guias.php">Limpiar</a>
            <span class="card-meta"><?php echo $total; ?> guía(s)</span>
        </form>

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

                        <h3><?php echo htmlspecialchars($guia["titulo"]); ?></h3>

                        <p class="card-meta">
                            <?php echo htmlspecialchars($guia["juego"]); ?> |
                            <?php echo htmlspecialchars($guia["categoria"]); ?> |
                            Dificultad:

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
                        </p>

                        <p><?php echo htmlspecialchars($guia["descripcion_corta"]); ?></p>

                        <?php if (!empty($guia["tags"])): ?>
                            <div class="tags">
                                <?php foreach (explode(", ", $guia["tags"]) as $tag): ?>
                                    <span class="tag">
                                        <?php echo htmlspecialchars($tag); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a class="btn" href="guia.php?id=<?php echo $guia["id_guia"]; ?>">
                            Ver guía
                        </a>

                    </div>
                <?php endforeach; ?>
            </div>

        <?php else: ?>

            <?php if ($categoriaActual): ?>
                <p class="section-text">
                    Todavía no hay guías aprobadas en esta categoría.
                </p>
            <?php else: ?>
                <p class="section-text">
                    Todavía no hay guías aprobadas.
                </p>
            <?php endif; ?>

        <?php endif; ?>

        <?php if ($paginas > 1): ?>
            <nav class="pager" aria-label="Páginas">
                <?php for ($n = 1; $n <= $paginas; $n++): ?>
                    <a class="btn <?php echo $n === $pagina ? "" : "secondary-btn"; ?>" href="guias.php?<?php echo htmlspecialchars(http_build_query(array_merge($_GET, ["pagina" => $n]))); ?>"><?php echo $n; ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>