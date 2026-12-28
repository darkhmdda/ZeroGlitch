<?php
require_once __DIR__ . "/../includes/seguridad.php";
require_once "../config/db.php";

if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_rol"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"] ?? "");
    $stmt = $pdo->prepare("SELECT id_usuario, usuario FROM usuarios WHERE (usuario = ? OR email = ?) AND rol = 'usuario' LIMIT 1");
    $stmt->execute([$login, $login]);

    if ($u = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $temporal = bin2hex(random_bytes(5));
        $pdo->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ?")
            ->execute([password_hash($temporal, PASSWORD_DEFAULT), $u["id_usuario"]]);
        $mensaje = "Contraseña temporal de " . $u["usuario"] . ": " . $temporal;
    } else {
        $error = "No existe un usuario normal con ese dato.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin - Restablecer contraseña</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<main class="container">
    <section class="guide-detail">
        <h2>Restablecer contraseña de un usuario</h2>
        <p class="section-text">Confirma que la persona es la dueña de la cuenta antes de darle la contraseña.</p>
        <?php if ($mensaje): ?><p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="login">Usuario o correo</label><input type="text" id="login" name="login" required></div>
            <button type="submit" class="btn">Generar contraseña temporal</button>
            <a class="btn secondary-btn" href="dashboard.php">Volver al panel</a>
        </form>
    </section>
</main>
</body>
</html>
