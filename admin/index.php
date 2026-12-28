<?php
require_once __DIR__ . "/../includes/seguridad.php";
require_once "../config/db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"]);
    $password = trim($_POST["password"]);

    $sql = "SELECT * FROM usuarios WHERE usuario = :usuario LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['usuario' => $usuario]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && $admin["rol"] === "admin" && $admin["estado"] === "activo" && password_verify($password, $admin["password"])) {
        session_regenerate_id(true);

unset($_SESSION["usuario_id"]);
unset($_SESSION["usuario_nombre"]);
unset($_SESSION["usuario_usuario"]);
unset($_SESSION["usuario_rol"]);

$_SESSION["admin_id"] = $admin["id_usuario"];
$_SESSION["admin_nombre"] = $admin["nombre"];
$_SESSION["admin_rol"] = $admin["rol"];

header("Location: dashboard.php");
exit;
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Admin - Zero Glitch</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="container">
    <section class="guide-detail">
        <h2>Panel de Administración</h2>
        <p class="section-text">Inicia sesión para gestionar juegos y guías.</p>

        <?php if ($error): ?>
            <p style="color: #ff4fd8;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <input type="text" name="usuario" placeholder="Usuario" required>
            <input type="password" name="password" placeholder="Contraseña" required>
            <button type="submit" class="btn">Entrar</button>
        </form>
    </section>
</main>

</body>
</html>