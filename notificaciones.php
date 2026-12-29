<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
$id_usuario = zg_exigir_sesion();
$s = $pdo->prepare("SELECT * FROM notificaciones WHERE id_usuario = ? ORDER BY id_notificacion DESC LIMIT 50");
$s->execute([$id_usuario]);
$avisos = $s->fetchAll(PDO::FETCH_ASSOC);
$pdo->prepare("UPDATE notificaciones SET leida = 1 WHERE id_usuario = ?")->execute([$id_usuario]);
include "includes/header.php";
?>
<main class="container">
    <section class="section">
        <h2>Avisos</h2>
        <?php if (!$avisos): ?><p class="section-text">No tienes avisos.</p><?php endif; ?>
        <?php foreach ($avisos as $a): ?>
            <a class="notice <?php echo $a["leida"] ? "" : "unread"; ?>" href="<?php echo htmlspecialchars($a["enlace"]); ?>">
                <?php echo htmlspecialchars($a["texto"]); ?>
                <small><?php echo date("d/m/Y H:i", strtotime($a["fecha"])); ?></small>
            </a>
        <?php endforeach; ?>
    </section>
</main>
<?php include "includes/footer.php"; ?>
