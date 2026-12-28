<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

$id = $_SESSION["usuario_id"] ?? $_SESSION["admin_id"] ?? null;
if (!$id) {
    header("Location: login.php");
    exit;
}

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // trim igual que en el login y el registro
    $actual = trim($_POST["actual"] ?? "");
    $nueva = trim($_POST["nueva"] ?? "");
    $confirmar = trim($_POST["confirmar"] ?? "");

    $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id]);

    if (!password_verify($actual, (string) $stmt->fetchColumn())) {
        $error = "La contraseña actual no es correcta.";
    } elseif (strlen($nueva) < 6) {
        $error = "La nueva contraseña debe tener al menos 6 caracteres.";
    } elseif ($nueva !== $confirmar) {
        $error = "Las contraseñas no coinciden.";
    } else {
        $pdo->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ?")
            ->execute([password_hash($nueva, PASSWORD_DEFAULT), $id]);
        session_regenerate_id(true);
        $mensaje = "Contraseña actualizada.";
    }
}

include "includes/header.php";
?>

<main class="container">
    <section class="guide-page account-card">
        <h2>Cambiar contraseña</h2>
        <?php if ($mensaje): ?><p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="actual">Contraseña actual</label><input type="password" id="actual" name="actual" required></div>
            <div class="form-group"><label for="nueva">Nueva contraseña</label><input type="password" id="nueva" name="nueva" required></div>
            <div class="form-group"><label for="confirmar">Confirmar nueva contraseña</label><input type="password" id="confirmar" name="confirmar" required></div>
            <button type="submit" class="btn">Guardar</button>
            <a class="btn secondary-btn" href="perfil.php">Volver</a>
        </form>
    </section>
</main>

<?php include "includes/footer.php"; ?>
