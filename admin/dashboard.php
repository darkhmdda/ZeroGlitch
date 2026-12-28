<?php
require_once __DIR__ . "/../includes/seguridad.php";
if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_rol"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

require_once "../config/db.php";

$totalJuegos = $pdo->query("SELECT COUNT(*) FROM juegos")->fetchColumn();
$totalGuias = $pdo->query("SELECT COUNT(*) FROM guias")->fetchColumn();
$totalCategorias = $pdo->query("SELECT COUNT(*) FROM categorias")->fetchColumn();

$totalSugeridos = $pdo->query("
    SELECT COUNT(*) 
    FROM juegos_sugeridos 
    WHERE estado = 'pendiente'
")->fetchColumn();

$totalSoporte = $pdo->query("
    SELECT COUNT(*) 
    FROM soporte_mensajes 
    WHERE estado = 'pendiente'
")->fetchColumn();

$sqlUltimasGuias = "
    SELECT 
        guias.titulo,
        guias.fecha_creacion,
        juegos.nombre AS juego,
        categorias.nombre AS categoria
    FROM guias
    INNER JOIN juegos ON guias.id_juego = juegos.id_juego
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    ORDER BY guias.fecha_creacion DESC
    LIMIT 5
";

$ultimasGuias = $pdo->query($sqlUltimasGuias)->fetchAll(PDO::FETCH_ASSOC);

$nombreAdmin = $_SESSION["admin_nombre"] ?? "Administrador";
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Admin - Zero Glitch</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=14">
</head>
<body>

<main class="container">

    <section class="admin-dashboard-top">

        <div>
            <h1>Bienvenido, <?php echo htmlspecialchars($nombreAdmin); ?></h1>
            <p class="section-text">
                Panel principal para administrar el contenido de Zero Glitch.
            </p>

            <div class="admin-dashboard-actions">
                <a class="btn" href="juegos.php">Administrar juegos</a>
                <a class="btn" href="guias.php">Administrar guías</a>
                <a class="btn" href="juegos-sugeridos.php">Juegos sugeridos</a>
                <a class="btn" href="soporte.php">Mensajes de soporte</a>
                <a class="btn secondary-btn" href="../index.php">Ver sitio</a>
                <a class="btn" href="restablecer.php">Restablecer contraseña</a>
                <a class="btn btn-delete" href="logout.php?csrf=<?php echo csrf_token(); ?>">Cerrar sesión</a>
            </div>
        </div>

        <a class="admin-isologo-link" href="../index.php" title="Ir al sitio">
            <img 
                class="admin-isologo" 
                src="../assets/img/isotipo-zero-glitch.png" 
                alt="Zero Glitch"
            >
        </a>

    </section>

    <section class="section">
        <h2>Resumen del sistema</h2>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3><?php echo $totalJuegos; ?></h3>
                <p>Juegos registrados</p>
            </div>

            <div class="dashboard-card">
                <h3><?php echo $totalGuias; ?></h3>
                <p>Guías registradas</p>
            </div>

            <div class="dashboard-card">
                <h3><?php echo $totalCategorias; ?></h3>
                <p>Categorías disponibles</p>
            </div>

            <a class="dashboard-card dashboard-card-link" href="juegos-sugeridos.php">
                <h3><?php echo $totalSugeridos; ?></h3>
                <p>Juegos sugeridos pendientes</p>
            </a>

            <a class="dashboard-card dashboard-card-link" href="soporte.php">
                <h3><?php echo $totalSoporte; ?></h3>
                <p>Mensajes de soporte pendientes</p>
            </a>

        </div>
    </section>

    <section class="section">
        <h2>Últimas guías agregadas</h2>

        <?php if (count($ultimasGuias) > 0): ?>

            <div class="admin-table">
                <table>
                    <thead>
                        <tr>
                            <th>Guía</th>
                            <th>Juego</th>
                            <th>Categoría</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($ultimasGuias as $guia): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($guia["titulo"]); ?></td>
                                <td><?php echo htmlspecialchars($guia["juego"]); ?></td>
                                <td><?php echo htmlspecialchars($guia["categoria"]); ?></td>
                                <td><?php echo htmlspecialchars($guia["fecha_creacion"]); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p class="section-text">
                Todavía no hay guías registradas.
            </p>

        <?php endif; ?>
    </section>

</main>

</body>
</html>