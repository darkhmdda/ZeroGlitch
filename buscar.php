<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
include "includes/header.php";

$busqueda = trim($_GET["q"] ?? "");

$resultadosGuias = [];
$resultadosUsuarios = [];

if ($busqueda !== "") {
    $sqlGuias = "
        SELECT
            guias.id_guia,
            guias.titulo,
            guias.descripcion_corta,
            guias.dificultad,
            guias.tipo,
            guias.imagen,
            guias.fecha_creacion,
            juegos.id_juego,
            juegos.nombre AS juego,
            categorias.nombre AS categoria,
            autores.id_usuario AS id_autor,
            autores.usuario AS autor_usuario,
            GROUP_CONCAT(tags.nombre ORDER BY tags.nombre ASC SEPARATOR ', ') AS tags
        FROM guias
        INNER JOIN juegos ON guias.id_juego = juegos.id_juego
        INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
        LEFT JOIN usuarios autores ON guias.id_usuario = autores.id_usuario
        LEFT JOIN guia_tags ON guias.id_guia = guia_tags.id_guia
        LEFT JOIN tags ON guia_tags.id_tag = tags.id_tag
        WHERE guias.estado = 'aprobada'
        AND (
            guias.titulo LIKE :busqueda OR
            guias.descripcion_corta LIKE :busqueda OR
            guias.contenido LIKE :busqueda OR
            guias.ubicacion LIKE :busqueda OR
            guias.tipo LIKE :busqueda OR
            guias.dificultad LIKE :busqueda OR
            juegos.nombre LIKE :busqueda OR
            categorias.nombre LIKE :busqueda OR
            tags.nombre LIKE :busqueda OR
            autores.nombre LIKE :busqueda OR
            autores.usuario LIKE :busqueda
        )
        GROUP BY 
            guias.id_guia,
            guias.titulo,
            guias.descripcion_corta,
            guias.dificultad,
            guias.tipo,
            guias.imagen,
            guias.fecha_creacion,
            juegos.id_juego,
            juegos.nombre,
            categorias.nombre,
            autores.id_usuario,
            autores.usuario
        ORDER BY guias.fecha_creacion DESC
    ";

    $stmtGuias = $pdo->prepare($sqlGuias);
    $stmtGuias->execute([
        "busqueda" => "%" . $busqueda . "%"
    ]);

    $resultadosGuias = $stmtGuias->fetchAll(PDO::FETCH_ASSOC);

    $sqlUsuarios = "
        SELECT
            usuarios.id_usuario,
            usuarios.nombre,
            usuarios.usuario,
            usuarios.rol,
            usuarios.foto_perfil,
            usuarios.biografia,
            usuarios.fecha_registro,
            (
                SELECT COUNT(*)
                FROM guias
                WHERE guias.id_usuario = usuarios.id_usuario
                AND guias.estado = 'aprobada'
            ) AS total_guias,
            (
                SELECT COUNT(*)
                FROM seguidores
                WHERE seguidores.id_seguido = usuarios.id_usuario
            ) AS total_seguidores
        FROM usuarios
        WHERE usuarios.estado = 'activo'
        AND (
            usuarios.nombre LIKE :busqueda OR
            usuarios.usuario LIKE :busqueda OR
            usuarios.biografia LIKE :busqueda
        )
        ORDER BY total_guias DESC, total_seguidores DESC, usuarios.nombre ASC
    ";

    $stmtUsuarios = $pdo->prepare($sqlUsuarios);
    $stmtUsuarios->execute([
        "busqueda" => "%" . $busqueda . "%"
    ]);

    $resultadosUsuarios = $stmtUsuarios->fetchAll(PDO::FETCH_ASSOC);
}
?>

<main class="container">

    <section class="section">
        <h2>Buscar guías y usuarios</h2>

        <p class="section-text">
            Encuentra información por juego, logro, mapa, habilidad, estrategia, categoría, etiqueta o usuario.
        </p>

        <form action="buscar.php" method="GET" class="search-box">
            <input 
                type="text" 
                name="q" 
                placeholder="Ejemplo: logros, dinero, mapas, DREDGE, UsuarioD1..."
                value="<?php echo htmlspecialchars($busqueda); ?>"
            >

            <button type="submit">Buscar</button>
        </form>
    </section>

    <section class="section">

        <?php if ($busqueda === ""): ?>

            <p class="section-text">
                Escribe una palabra clave para iniciar la búsqueda.
            </p>

        <?php elseif (count($resultadosGuias) > 0 || count($resultadosUsuarios) > 0): ?>

            <h2>Resultados para: <?php echo htmlspecialchars($busqueda); ?></h2>

            <div class="clear-area">
                <a class="clear-btn" href="buscar.php">
                    Limpiar búsqueda
                </a>
            </div>

            <?php if (count($resultadosUsuarios) > 0): ?>

                <h2>Usuarios encontrados</h2>

                <div class="cards search-users-grid">

                    <?php foreach ($resultadosUsuarios as $usuario): ?>

                        <?php
                            $fotoPerfil = $usuario["foto_perfil"] ?? "";

                            if (empty($fotoPerfil)) {
                                $fotoPerfil = "default-avatar.png";
                            }

                            $rutaFoto = "assets/img/perfiles/" . $fotoPerfil;

                            if (!file_exists($rutaFoto)) {
                                $rutaFoto = "assets/img/perfiles/default-avatar.png";
                            }
                        ?>

                        <div class="card user-result-card">

                            <img 
                                class="search-user-avatar" 
                                src="<?php echo htmlspecialchars($rutaFoto); ?>" 
                                alt="Foto de perfil de <?php echo htmlspecialchars($usuario["usuario"]); ?>"
                            >

                            <h3><?php echo htmlspecialchars($usuario["nombre"]); ?></h3>

                            <p class="profile-username">
                                @<?php echo htmlspecialchars($usuario["usuario"]); ?>
                            </p>

                            <?php if (!empty($usuario["biografia"])): ?>
                                <p>
                                    <?php echo htmlspecialchars(mb_strimwidth($usuario["biografia"], 0, 120, "...", "UTF-8")); ?>
                                </p>
                            <?php else: ?>
                                <p class="section-text">
                                    Sin biografía.
                                </p>
                            <?php endif; ?>

                            <p class="user-result-meta">
                                <?php echo $usuario["total_guias"]; ?> guías |
                                <?php echo $usuario["total_seguidores"]; ?> seguidores
                            </p>

                            <a class="btn" href="usuario.php?id=<?php echo $usuario["id_usuario"]; ?>">
                                Ver perfil
                            </a>

                        </div>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <?php if (count($resultadosGuias) > 0): ?>

                <h2>Guías encontradas</h2>

                <div class="cards">
                    <?php foreach ($resultadosGuias as $guia): ?>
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

                            <?php if (!empty($guia["id_autor"])): ?>
                                <p class="card-meta">
                                    Autor:
                                    <a href="usuario.php?id=<?php echo $guia["id_autor"]; ?>">
                                        @<?php echo htmlspecialchars($guia["autor_usuario"]); ?>
                                    </a>
                                </p>
                            <?php endif; ?>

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

                            <a class="btn secondary-btn" href="juego.php?id=<?php echo $guia["id_juego"]; ?>">
                                Ver juego
                            </a>

                        </div>
                    <?php endforeach; ?>
                </div>

            <?php endif; ?>

        <?php else: ?>

            <p class="section-text">
                No se encontraron guías ni usuarios para "<?php echo htmlspecialchars($busqueda); ?>".
            </p>

            <div class="clear-area">
                <a class="clear-btn" href="buscar.php">
                    Limpiar búsqueda
                </a>
            </div>

        <?php endif; ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>
