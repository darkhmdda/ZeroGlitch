<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: index.php");
    exit;
}

$id_perfil = (int) $_GET["id"];

$id_logueado = null;
$tipoSesion = null;

if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin") {
    $id_logueado = $_SESSION["admin_id"];
    $tipoSesion = "admin";
} elseif (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario") {
    $id_logueado = $_SESSION["usuario_id"];
    $tipoSesion = "usuario";
}

$sql = "
    SELECT 
        id_usuario,
        nombre,
        usuario,
        rol,
        estado,
        fecha_registro,
        foto_perfil,
        biografia,
        sitio_web
    FROM usuarios
    WHERE id_usuario = :id_usuario
    AND estado = 'activo'
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "id_usuario" => $id_perfil
]);

$perfil = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$perfil) {
    header("Location: index.php");
    exit;
}

$sqlTotalGuias = "
    SELECT COUNT(*)
    FROM guias
    WHERE id_usuario = :id_usuario
    AND estado = 'aprobada'
";

$stmtTotalGuias = $pdo->prepare($sqlTotalGuias);
$stmtTotalGuias->execute([
    "id_usuario" => $id_perfil
]);

$totalGuias = $stmtTotalGuias->fetchColumn();

$sqlSeguidores = "
    SELECT COUNT(*)
    FROM seguidores
    WHERE id_seguido = :id_usuario
";

$stmtSeguidores = $pdo->prepare($sqlSeguidores);
$stmtSeguidores->execute([
    "id_usuario" => $id_perfil
]);

$totalSeguidores = $stmtSeguidores->fetchColumn();

$sqlSiguiendo = "
    SELECT COUNT(*)
    FROM seguidores
    WHERE id_seguidor = :id_usuario
";

$stmtSiguiendo = $pdo->prepare($sqlSiguiendo);
$stmtSiguiendo->execute([
    "id_usuario" => $id_perfil
]);

$totalSiguiendo = $stmtSiguiendo->fetchColumn();

$yaSigue = false;

if ($id_logueado && $id_logueado != $id_perfil) {
    $sqlYaSigue = "
        SELECT COUNT(*)
        FROM seguidores
        WHERE id_seguidor = :id_seguidor
        AND id_seguido = :id_seguido
    ";

    $stmtYaSigue = $pdo->prepare($sqlYaSigue);
    $stmtYaSigue->execute([
        "id_seguidor" => $id_logueado,
        "id_seguido" => $id_perfil
    ]);

    $yaSigue = $stmtYaSigue->fetchColumn() > 0;
}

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
    AND guias.estado = 'aprobada'
    ORDER BY guias.fecha_creacion DESC
";

$stmtGuias = $pdo->prepare($sqlGuias);
$stmtGuias->execute([
    "id_usuario" => $id_perfil
]);

$guiasPerfil = $stmtGuias->fetchAll(PDO::FETCH_ASSOC);

$fotoPerfil = $perfil["foto_perfil"] ?? "";

if (empty($fotoPerfil)) {
    $fotoPerfil = "default-avatar.png";
}

$rutaFoto = "assets/img/perfiles/" . $fotoPerfil;

if (!file_exists($rutaFoto)) {
    $rutaFoto = "assets/img/perfiles/default-avatar.png";
}

$rol = $perfil["rol"] ?? "";
$claseRol = "role-user";

if ($rol === "admin") {
    $claseRol = "role-admin";
}

include "includes/header.php";
?>

<main class="container">

    <section class="profile-hero">

        <div class="profile-main-info">

            <img 
                class="profile-avatar" 
                src="<?php echo htmlspecialchars($rutaFoto); ?>" 
                alt="Foto de perfil de <?php echo htmlspecialchars($perfil["usuario"]); ?>"
            >

            <div>
                <h2><?php echo htmlspecialchars($perfil["nombre"]); ?></h2>

                <p class="profile-username">
                    @<?php echo htmlspecialchars($perfil["usuario"]); ?>
                </p>

                <div class="profile-badges">
                    <span class="role-badge <?php echo $claseRol; ?>">
                        <?php echo htmlspecialchars($rol); ?>
                    </span>
                </div>
            </div>

        </div>

        <div class="profile-actions">

            <?php if ($id_logueado && $id_logueado != $id_perfil && $tipoSesion === "usuario"): ?>

                <?php if ($yaSigue): ?>
                    <a class="btn secondary-btn" href="dejar-seguir.php?id=<?php echo $id_perfil; ?>&csrf=<?php echo csrf_token(); ?>">
                        Dejar de seguir
                    </a>
                <?php else: ?>
                    <a class="btn" href="seguir.php?id=<?php echo $id_perfil; ?>&csrf=<?php echo csrf_token(); ?>">
                        Seguir
                    </a>
                <?php endif; ?>

            <?php elseif (!$id_logueado): ?>

                <a class="btn" href="login.php">
                    Iniciar sesión para seguir
                </a>

            <?php elseif ($id_logueado == $id_perfil): ?>

                <a class="btn" href="perfil.php">
                    Mi perfil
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

    </section>

    <section class="guide-page account-card profile-section">

        <h2>Sobre este usuario</h2>

        <?php if (!empty($perfil["biografia"])): ?>
            <div class="profile-bio-box">
                <p><?php echo nl2br(htmlspecialchars($perfil["biografia"])); ?></p>
            </div>
        <?php else: ?>
            <p class="section-text">
                Este usuario todavía no tiene biografía.
            </p>
        <?php endif; ?>

        <?php if (enlace_valido($perfil["sitio_web"] ?? "")): ?>
            <div class="profile-site-box">
                <h3>Sitio web</h3>

                <a 
                    href="<?php echo htmlspecialchars($perfil["sitio_web"]); ?>" 
                    target="_blank"
                    rel="noopener noreferrer"
                >
                    <?php echo htmlspecialchars($perfil["sitio_web"]); ?>
                </a>
            </div>
        <?php endif; ?>

    </section>

    <section class="section">

        <h2>Guías publicadas por <?php echo htmlspecialchars($perfil["usuario"]); ?></h2>

        <?php if (count($guiasPerfil) > 0): ?>

            <div class="cards">

                <?php foreach ($guiasPerfil as $guia): ?>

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
                Este usuario todavía no tiene guías aprobadas.
            </p>

        <?php endif; ?>

    </section>

</main>

<?php include "includes/footer.php"; ?>