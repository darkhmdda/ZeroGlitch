<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

$id_usuario = null;
$tipoSesion = null;

if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin") {
    $id_usuario = $_SESSION["admin_id"];
    $tipoSesion = "admin";
} elseif (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario") {
    $id_usuario = $_SESSION["usuario_id"];
    $tipoSesion = "usuario";
} else {
    header("Location: login.php");
    exit;
}

$sql = "
    SELECT 
        id_usuario, 
        nombre, 
        usuario, 
        email, 
        rol, 
        estado, 
        fecha_registro,
        foto_perfil,
        biografia,
        sitio_web
    FROM usuarios
    WHERE id_usuario = :id_usuario
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "id_usuario" => $id_usuario
]);

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

$sqlTotalGuias = "
    SELECT COUNT(*) 
    FROM guias 
    WHERE id_usuario = :id_usuario
";

$stmtTotalGuias = $pdo->prepare($sqlTotalGuias);
$stmtTotalGuias->execute([
    "id_usuario" => $id_usuario
]);

$totalGuias = $stmtTotalGuias->fetchColumn();

$sqlSeguidores = "
    SELECT COUNT(*) 
    FROM seguidores 
    WHERE id_seguido = :id_usuario
";

$stmtSeguidores = $pdo->prepare($sqlSeguidores);
$stmtSeguidores->execute([
    "id_usuario" => $id_usuario
]);

$totalSeguidores = $stmtSeguidores->fetchColumn();

$sqlSiguiendo = "
    SELECT COUNT(*) 
    FROM seguidores 
    WHERE id_seguidor = :id_usuario
";

$stmtSiguiendo = $pdo->prepare($sqlSiguiendo);
$stmtSiguiendo->execute([
    "id_usuario" => $id_usuario
]);

$totalSiguiendo = $stmtSiguiendo->fetchColumn();


$sqlTotalFavoritos = "
    SELECT COUNT(*)
    FROM guia_favoritos
    WHERE id_usuario = :id_usuario
";

$stmtTotalFavoritos = $pdo->prepare($sqlTotalFavoritos);
$stmtTotalFavoritos->execute([
    "id_usuario" => $id_usuario
]);

$totalFavoritos = $stmtTotalFavoritos->fetchColumn();

$sqlFavoritos = "
    SELECT 
        guias.id_guia,
        guias.titulo,
        guias.descripcion_corta,
        guias.dificultad,
        guias.imagen,
        guias.fecha_creacion,
        guia_favoritos.fecha_creacion AS fecha_favorito,
        juegos.nombre AS juego,
        categorias.nombre AS categoria,
        autores.id_usuario AS id_autor,
        autores.usuario AS autor_usuario
    FROM guia_favoritos
    INNER JOIN guias ON guia_favoritos.id_guia = guias.id_guia
    INNER JOIN juegos ON guias.id_juego = juegos.id_juego
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    LEFT JOIN usuarios autores ON guias.id_usuario = autores.id_usuario
    WHERE guia_favoritos.id_usuario = :id_usuario
    AND guias.estado = 'aprobada'
    ORDER BY guia_favoritos.fecha_creacion DESC
    LIMIT 6
";

$stmtFavoritos = $pdo->prepare($sqlFavoritos);
$stmtFavoritos->execute([
    "id_usuario" => $id_usuario
]);

$favoritosUsuario = $stmtFavoritos->fetchAll(PDO::FETCH_ASSOC);

$sqlGuias = "
    SELECT 
        guias.id_guia,
        guias.titulo,
        guias.descripcion_corta,
        guias.dificultad,
        guias.imagen,
        guias.fecha_creacion,
        juegos.nombre AS juego,
        categorias.nombre AS categoria
    FROM guias
    INNER JOIN juegos ON guias.id_juego = juegos.id_juego
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    WHERE guias.id_usuario = :id_usuario
    ORDER BY guias.fecha_creacion DESC
    LIMIT 6
";

$stmtGuias = $pdo->prepare($sqlGuias);
$stmtGuias->execute([
    "id_usuario" => $id_usuario
]);

$guiasUsuario = $stmtGuias->fetchAll(PDO::FETCH_ASSOC);

$fotoPerfil = $usuario["foto_perfil"] ?? "";

if (empty($fotoPerfil)) {
    $fotoPerfil = "default-avatar.png";
}

$rutaFoto = "assets/img/perfiles/" . $fotoPerfil;

if (!file_exists($rutaFoto)) {
    $rutaFoto = "assets/img/perfiles/default-avatar.png";
}

$rol = $usuario["rol"] ?? "";
$claseRol = "role-user";

if ($rol === "admin") {
    $claseRol = "role-admin";
}

$estado = $usuario["estado"] ?? "";
$claseEstado = "status-inactive";

if ($estado === "activo") {
    $claseEstado = "status-active";
}

include "includes/header.php";
?>

<main class="container">

    <section class="profile-hero">

        <div class="profile-main-info">

            <img 
                class="profile-avatar" 
                src="<?php echo htmlspecialchars($rutaFoto); ?>" 
                alt="Foto de perfil de <?php echo htmlspecialchars($usuario["usuario"]); ?>"
            >

            <div>
                <h2><?php echo htmlspecialchars($usuario["nombre"]); ?></h2>

                <p class="profile-username">
                    @<?php echo htmlspecialchars($usuario["usuario"]); ?>
                </p>

                <div class="profile-badges">
                    <span class="role-badge <?php echo $claseRol; ?>">
                        <?php echo htmlspecialchars($rol); ?>
                    </span>

                    <span class="status-badge <?php echo $claseEstado; ?>">
                        <?php echo htmlspecialchars($estado); ?>
                    </span>
                </div>
            </div>

        </div>

        <div class="profile-actions">

    <a class="btn" href="editar-perfil.php">
        Editar perfil
    </a>

    <a class="btn secondary-btn" href="cambiar-password.php">
        Cambiar contraseña
    </a>

    <?php if ($tipoSesion === "admin"): ?>
        <a class="btn secondary-btn" href="admin/dashboard.php">
            Panel admin
        </a>
    <?php endif; ?>

</div>

    </section>

    <section class="profile-stats">

        <div class="profile-stat-card">
            <h3><?php echo $totalGuias; ?></h3>
            <p>Guías publicadas</p>
        </div>

        <div class="profile-stat-card">
            <h3><?php echo $totalSeguidores; ?></h3>
            <p>Seguidores</p>
        </div>

        <div class="profile-stat-card">
            <h3><?php echo $totalSiguiendo; ?></h3>
            <p>Siguiendo</p>
        </div>

        <div class="profile-stat-card">
            <h3><?php echo $totalFavoritos; ?></h3>
            <p>Favoritos</p>
        </div>

    </section>

    <section class="guide-page account-card profile-section">

        <h2>Información del perfil</h2>

        <div class="guide-info-grid">

            <div class="guide-info-item">
                <span class="guide-info-label">Nombre visible</span>
                <span class="guide-info-value">
                    <?php echo htmlspecialchars($usuario["nombre"]); ?>
                </span>
            </div>

            <div class="guide-info-item">
                <span class="guide-info-label">Nombre de usuario</span>
                <span class="guide-info-value">
                    @<?php echo htmlspecialchars($usuario["usuario"]); ?>
                </span>
            </div>

            <div class="guide-info-item">
                <span class="guide-info-label">Correo electrónico</span>
                <span class="guide-info-value">
                    <?php echo !empty($usuario["email"]) ? htmlspecialchars($usuario["email"]) : "Sin correo registrado"; ?>
                </span>
            </div>

            <div class="guide-info-item">
                <span class="guide-info-label">Fecha de registro</span>
                <span class="guide-info-value">
                    <?php echo htmlspecialchars($usuario["fecha_registro"]); ?>
                </span>
            </div>

        </div>

        <div class="profile-bio-box">

            <h3>Biografía</h3>

            <?php if (!empty($usuario["biografia"])): ?>
                <p><?php echo nl2br(htmlspecialchars($usuario["biografia"])); ?></p>
            <?php else: ?>
                <p class="section-text">Todavía no hay biografía.</p>
            <?php endif; ?>

        </div>

        <?php if (!empty($usuario["sitio_web"])): ?>
            <div class="profile-site-box">
                <h3>Sitio web</h3>

                <a 
                    href="<?php echo htmlspecialchars($usuario["sitio_web"]); ?>" 
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <?php echo htmlspecialchars($usuario["sitio_web"]); ?>
                </a>
            </div>
        <?php endif; ?>

    </section>


    <section class="section">

        <h2>Mis favoritos</h2>

        <?php if (count($favoritosUsuario) > 0): ?>

            <div class="cards">

                <?php foreach ($favoritosUsuario as $favorito): ?>

                    <div class="card">

                        <?php
                            $rutaImagenFavorito = "assets/img/guias/" . $favorito["imagen"];
                        ?>

                        <?php if (!empty($favorito["imagen"]) && file_exists($rutaImagenFavorito)): ?>
                            <img 
                                class="guide-card-img" 
                                src="<?php echo htmlspecialchars($rutaImagenFavorito); ?>" 
                                alt="<?php echo htmlspecialchars($favorito["titulo"]); ?>"
                            >
                        <?php else: ?>
                            <div class="guide-card-img placeholder-img">
                                Sin imagen
                            </div>
                        <?php endif; ?>

                        <h3><?php echo htmlspecialchars($favorito["titulo"]); ?></h3>

                        <p class="card-meta">
                            <?php echo htmlspecialchars($favorito["juego"]); ?> |
                            <?php echo htmlspecialchars($favorito["categoria"]); ?>
                        </p>

                        <?php if (!empty($favorito["id_autor"])): ?>
                            <p class="card-meta">
                                Autor:
                                <a href="usuario.php?id=<?php echo $favorito["id_autor"]; ?>">
                                    @<?php echo htmlspecialchars($favorito["autor_usuario"]); ?>
                                </a>
                            </p>
                        <?php endif; ?>

                        <p>
                            <?php echo htmlspecialchars($favorito["descripcion_corta"]); ?>
                        </p>

                        <div class="profile-actions favorite-card-actions">

                            <a class="btn" href="guia.php?id=<?php echo $favorito["id_guia"]; ?>">
                                Ver guía
                            </a>

                            <a class="btn secondary-btn" href="favorito-guia.php?id=<?php echo $favorito["id_guia"]; ?>&volver=perfil&csrf=<?php echo csrf_token(); ?>">
                                Quitar favorito
                            </a>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="no-results">
                Todavía no has añadido guías a favoritos.
            </p>

        <?php endif; ?>

    </section>

    <section class="section">

        <h2>Mis guías recientes</h2>

        <?php if (count($guiasUsuario) > 0): ?>

            <div class="cards">

                <?php foreach ($guiasUsuario as $guia): ?>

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
                            <?php echo htmlspecialchars($guia["categoria"]); ?>
                        </p>

                        <p>
                            <?php echo htmlspecialchars($guia["descripcion_corta"]); ?>
                        </p>

                        <a class="btn" href="guia.php?id=<?php echo $guia["id_guia"]; ?>">
                            Ver guía
                        </a>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p class="no-results">
                Todavía no has publicado guías.
            </p>

        <?php endif; ?>

    </section>

    <?php
        require_once "includes/progreso-juegos.php";
        $progresoJuegos = zg_progreso_juegos($pdo, $id_usuario);
    ?>
    <section class="section">
        <h2>Mi progreso por juego</h2>
        <?php if ($progresoJuegos) { zg_barras_progreso($progresoJuegos); } else { echo '<p class="section-text">Abre una guía, activa el checklist y marca lo que completes.</p>'; } ?>
    </section>

</main>

<?php include "includes/footer.php"; ?>