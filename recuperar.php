<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"] ?? "");

    if ($login === "" || strlen($login) > 150) {
        $error = "Escribe tu usuario o correo.";
    } elseif (time() - ($_SESSION["ultima_recuperacion"] ?? 0) < 60) {
        $error = "Espera un minuto antes de enviar otra solicitud.";
    } else {
        $stmt = $pdo->prepare("SELECT id_usuario, nombre, email FROM usuarios WHERE usuario = :a OR email = :b LIMIT 1");
        $stmt->execute(["a" => $login, "b" => $login]);

        if ($u = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $pdo->prepare("INSERT INTO soporte_mensajes (id_usuario, nombre, email, tipo, asunto, mensaje)
                           VALUES (?, ?, ?, 'Cuenta', 'Recuperar contraseña', ?)")
                ->execute([$u["id_usuario"], $u["nombre"], $u["email"], "Solicitud para la cuenta: " . $login]);
        }

        $_SESSION["ultima_recuperacion"] = time();
        // Mismo mensaje exista o no, para no revelar qué cuentas hay
        $mensaje = "Si la cuenta existe, un administrador recibió tu solicitud.";
    }
}

include "includes/header.php";
?>

<main class="container">
    <section class="guide-page account-card">
        <h2>Recuperar acceso</h2>
        <p class="section-text">Un administrador revisará tu solicitud y te dará una contraseña temporal.</p>
        <?php if ($mensaje): ?><p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p><?php endif; ?>
        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>
        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="login">Usuario o correo</label><input type="text" id="login" name="login" required></div>
            <button type="submit" class="btn">Enviar solicitud</button>
            <a class="btn secondary-btn" href="login.php">Volver</a>
        </form>
    </section>
</main>

<?php include "includes/footer.php"; ?>
