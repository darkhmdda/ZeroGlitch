<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

$error = "";

if (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario") {
    header("Location: index.php");
    exit;
}

if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin") {
    header("Location: admin/dashboard.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login = trim($_POST["login"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($login === "" || $password === "") {
        $error = "Debes escribir tu usuario/correo y contraseña.";
    } else {
        $sql = "
            SELECT * 
            FROM usuarios 
            WHERE usuario = :login OR email = :login
            LIMIT 1
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "login" => $login
        ]);

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$usuario) {
            $error = "La cuenta no existe.";
        } elseif ($usuario["estado"] !== "activo") {
            $error = "Esta cuenta no está activa.";
        } elseif (!password_verify($password, $usuario["password"])) {
            $error = "Contraseña incorrecta.";
        } else {
            session_regenerate_id(true);

            unset($_SESSION["admin_id"]);
            unset($_SESSION["admin_nombre"]);
            unset($_SESSION["admin_rol"]);

            unset($_SESSION["usuario_id"]);
            unset($_SESSION["usuario_nombre"]);
            unset($_SESSION["usuario_usuario"]);
            unset($_SESSION["usuario_rol"]);

            if ($usuario["rol"] === "admin") {
                $_SESSION["admin_id"] = $usuario["id_usuario"];
                $_SESSION["admin_nombre"] = $usuario["nombre"];
                $_SESSION["admin_rol"] = $usuario["rol"];

                header("Location: admin/dashboard.php");
                exit;
            }

            if ($usuario["rol"] === "usuario") {
                $_SESSION["usuario_id"] = $usuario["id_usuario"];
                $_SESSION["usuario_nombre"] = $usuario["nombre"];
                $_SESSION["usuario_usuario"] = $usuario["usuario"];
                $_SESSION["usuario_rol"] = $usuario["rol"];

                header("Location: index.php");
                exit;
            }

            $error = "Rol de usuario no válido.";
        }
    }
}

include "includes/header.php";
?>

<main class="container">

    <section class="guide-page account-card">
        <h2>Iniciar sesión</h2>

        <p class="section-text">
            Accede a tu cuenta para participar en la comunidad de Zero Glitch.
        </p>

        <?php if ($error): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>

            <div class="form-group">
    <label for="login">Correo electrónico o nombre de usuario</label>
    <input 
        type="text" 
        id="login"
        name="login" 
        placeholder="Ejemplo: usuario123 o correo@email.com"
        required
    >
</div>

<div class="form-group">
    <label for="password">Contraseña</label>
    <input 
        type="password" 
        id="password"
        name="password" 
        placeholder="Escribe tu contraseña"
        required
    >
</div>

            <button type="submit" class="btn">
                Entrar
            </button>

            <a class="btn secondary-btn" href="registro.php">
                Crear cuenta
            </a>

            <a class="clear-btn" href="recuperar.php">
                No puedo acceder
            </a>

        </form>
    </section>

</main>

<?php include "includes/footer.php"; ?>