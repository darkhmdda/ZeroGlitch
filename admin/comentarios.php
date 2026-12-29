<?php
require_once __DIR__ . "/../includes/seguridad.php";
require_once "../config/db.php";
if (!zg_es_admin()) {
    header("Location: index.php");
    exit;
}
$lista = $pdo->query("SELECT c.*, u.usuario, g.titulo FROM comentarios c
    LEFT JOIN usuarios u ON u.id_usuario = c.id_usuario LEFT JOIN guias g ON g.id_guia = c.id_guia
    ORDER BY c.reportado DESC, c.id_comentario DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Comentarios</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<main class="container">
    <h2>Comentarios (reportados primero)</h2>
    <p><a class="btn secondary-btn" href="dashboard.php">Volver al panel</a></p>
    <?php if (!$lista): ?><p>No hay comentarios.</p><?php endif; ?>
    <?php foreach ($lista as $c): ?>
        <div class="card">
            <p class="card-meta"><?php echo $c["reportado"] ? "⚠ REPORTADO · " : ""; ?><?php echo htmlspecialchars(($c["usuario"] ?? "?") . " en " . ($c["titulo"] ?? "?")); ?></p>
            <p><?php echo nl2br(htmlspecialchars($c["texto"])); ?></p>
            <?php foreach ($c["reportado"] ? ["conservar" => "Conservar", "borrar" => "Borrar"] : ["borrar" => "Borrar"] as $a => $t): ?>
                <form method="POST" action="../comentario.php" class="inline-form">
<?php echo csrf_campo(); ?>
                    <input type="hidden" name="accion" value="<?php echo $a; ?>"><input type="hidden" name="volver" value="admin">
                    <input type="hidden" name="id_comentario" value="<?php echo (int) $c["id_comentario"]; ?>">
                    <button class="btn <?php echo $a === "borrar" ? "btn-delete" : "secondary-btn"; ?>"><?php echo $t; ?></button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</main>
</body>
</html>
