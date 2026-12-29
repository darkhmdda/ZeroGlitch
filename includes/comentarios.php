<?php
$s = $pdo->prepare("SELECT c.*, u.usuario FROM comentarios c LEFT JOIN usuarios u ON u.id_usuario = c.id_usuario
                    WHERE c.id_guia = ? ORDER BY c.id_comentario");
$s->execute([$id]);
$comentarios = $s->fetchAll(PDO::FETCH_ASSOC);
$yo = zg_usuario();

function formComentario($accion, $guia, $comentario, $texto) {
    echo '<form method="POST" action="comentario.php">' . csrf_campo()
        . '<input type="hidden" name="accion" value="' . $accion . '"><input type="hidden" name="id_guia" value="' . (int) $guia
        . '"><input type="hidden" name="id_comentario" value="' . (int) $comentario . '"><button class="link-btn">' . $texto . '</button></form>';
}
?>
<section class="comments" id="comentarios">
    <h2>Comentarios (<?php echo count($comentarios); ?>)</h2>
    <?php if (!empty($_SESSION["aviso_comentario"])): ?>
        <p class="admin-message"><?php echo htmlspecialchars($_SESSION["aviso_comentario"]); unset($_SESSION["aviso_comentario"]); ?></p>
    <?php endif; ?>
    <?php foreach ($comentarios as $c): ?>
        <div class="comment">
            <p class="card-meta"><strong><?php echo htmlspecialchars($c["usuario"] ?? "Usuario eliminado"); ?></strong> · <?php echo date("d/m/Y H:i", strtotime($c["fecha"])); ?></p>
            <p><?php echo nl2br(htmlspecialchars($c["texto"])); ?></p>
            <?php if ($yo): ?>
                <div class="comment-actions">
                    <?php if (zg_es_admin() || (int) $c["id_usuario"] === $yo) formComentario("borrar", $id, $c["id_comentario"], "Borrar"); ?>
                    <?php if ((int) $c["id_usuario"] !== $yo) formComentario("reportar", $id, $c["id_comentario"], "Reportar"); ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <?php if ($yo): ?>
        <form method="POST" action="comentario.php" class="admin-form">
<?php echo csrf_campo(); ?>
            <input type="hidden" name="accion" value="agregar">
            <input type="hidden" name="id_guia" value="<?php echo (int) $id; ?>">
            <div class="form-group"><label for="texto">Tu comentario</label>
                <textarea id="texto" name="texto" class="comment-box" maxlength="1000" required></textarea></div>
            <button type="submit" class="btn">Comentar</button>
        </form>
    <?php else: ?>
        <p><a href="login.php">Inicia sesión</a> para comentar.</p>
    <?php endif; ?>
</section>
