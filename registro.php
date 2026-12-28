<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
include "includes/header.php";

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = trim($_POST["password"] ?? "");
    $confirmar_password = trim($_POST["confirmar_password"] ?? "");

    if ($usuario === "" || $email === "" || $password === "" || $confirmar_password === "") {
        $error = "Todos los campos son obligatorios.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no es válido.";
    } elseif (strlen($usuario) < 3) {
        $error = "El nombre de usuario debe tener al menos 3 caracteres.";
    } elseif (strlen($password) < 6) {
        $error = "La contraseña debe tener al menos 6 caracteres.";
    } elseif ($password !== $confirmar_password) {
        $error = "Las contraseñas no coinciden.";
    } else {
        $sqlVerificar = "
            SELECT id_usuario 
            FROM usuarios 
            WHERE usuario = :usuario OR email = :email
            LIMIT 1
        ";

        $stmtVerificar = $pdo->prepare($sqlVerificar);
        $stmtVerificar->execute([
            "usuario" => $usuario,
            "email" => $email
        ]);

        $existeUsuario = $stmtVerificar->fetch(PDO::FETCH_ASSOC);

        if ($existeUsuario) {
            $error = "El nombre de usuario o correo ya está registrado.";
        } else {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $sqlInsert = "
                INSERT INTO usuarios (nombre, usuario, email, password, rol, estado)
                VALUES (:nombre, :usuario, :email, :password, 'usuario', 'activo')
            ";

            $stmtInsert = $pdo->prepare($sqlInsert);
            $stmtInsert->execute([
                "nombre" => $usuario,
                "usuario" => $usuario,
                "email" => $email,
                "password" => $passwordHash
            ]);

            $mensaje = "Cuenta creada correctamente. Ya puedes iniciar sesión.";
        }
    }
}
?>

<main class="container">

    <section class="guide-page account-card">
        <h2>Crear cuenta</h2>

        <p class="section-text">
            Regístrate para participar en la comunidad de Zero Glitch.
        </p>

        <?php if ($mensaje): ?>
            <p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>

            <div class="form-group">
    <label for="usuario">Nombre de usuario</label>
    <input 
        type="text" 
        id="usuario"
        name="usuario" 
        placeholder=""
        required
    >
    <p class="form-help">Este será el nombre que verán otros usuarios.</p>
</div>

<div class="form-group">
    <label for="email">Correo electrónico</label>
    <input 
        type="email" 
        id="email"
        name="email" 
        placeholder="Ejemplo: correo@email.com"
        required
    >
</div>

<div class="form-group">
    <label for="password">Contraseña</label>
    <input 
        type="password" 
        id="password"
        name="password" 
        placeholder="Mínimo 6 caracteres"
        required
    >
</div>

<div class="form-group">
    <label for="confirmar_password">Confirmar contraseña</label>
    <input 
        type="password" 
        id="confirmar_password"
        name="confirmar_password" 
        placeholder="Repite tu contraseña"
        required
    >
</div>

            <button type="submit" class="btn">
                Crear cuenta
            </button>

            <a class="btn secondary-btn" href="login.php">
                Ya tengo cuenta
            </a>

        </form>
    </section>

</main>

<?php include "includes/footer.php"; ?>