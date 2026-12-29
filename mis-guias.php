<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
$id_usuario = zg_exigir_sesion();

$s = $pdo->prepare("SELECT g.id_guia, g.titulo, g.estado, j.nombre AS juego FROM guias g
                    JOIN juegos j ON j.id_juego = g.id_juego WHERE g.id_usuario = ? ORDER BY g.id_guia DESC");
$s->execute([$id_usuario]);
$guias = $s->fetchAll(PDO::FETCH_ASSOC);
include "includes/header.php";
?>
<main class="container">
    <section class="section">
        <h2>Mis guías</h2>
        <p><a class="btn" href="crear-guia.php">Crear guía</a></p>
        <?php if (!$guias): ?><p class="section-text">Todavía no tienes guías.</p><?php endif; ?>
        <div class="cards">
        <?php foreach ($guias as $g): ?>
            <div class="card">
                <h3><?php echo htmlspecialchars($g["titulo"]); ?></h3>
                <p class="card-meta"><?php echo htmlspecialchars($g["juego"]); ?> | <span class="estado estado-<?php echo htmlspecialchars($g["estado"]); ?>"><?php echo htmlspecialchars($g["estado"]); ?></span></p>
                <a class="btn" href="crear-guia.php?id=<?php echo (int) $g["id_guia"]; ?>">Editar</a>
                <?php if ($g["estado"] === "aprobada"): ?><a class="btn secondary-btn" href="guia.php?id=<?php echo (int) $g["id_guia"]; ?>">Ver</a><?php endif; ?>
            </div>
        <?php endforeach; ?>
        </div>
    </section>
</main>
<?php include "includes/footer.php"; ?>
