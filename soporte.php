<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

$id_usuario = null;
$nombre = "";
$email = "";

$mensajeExito = "";
$error = "";

if (isset($_SESSION["usuario_id"])) {
    $id_usuario = $_SESSION["usuario_id"];
} elseif (isset($_SESSION["admin_id"])) {
    $id_usuario = $_SESSION["admin_id"];
}

if ($id_usuario) {
    $sqlUsuario = "SELECT nombre, email FROM usuarios WHERE id_usuario = :id_usuario";
    $stmtUsuario = $pdo->prepare($sqlUsuario);
    $stmtUsuario->execute([
        "id_usuario" => $id_usuario
    ]);

    $usuario = $stmtUsuario->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        $nombre = $usuario["nombre"] ?? "";
        $email = $usuario["email"] ?? "";
    }
}

$tipo = "";
$asunto = "";
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $tipo = trim($_POST["tipo"] ?? "");
    $asunto = trim($_POST["asunto"] ?? "");
    $mensaje = trim($_POST["mensaje"] ?? "");

    if ($nombre === "" || $tipo === "" || $asunto === "" || $mensaje === "") {
        $error = "Completa los campos obligatorios.";
    } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "El correo electrónico no tiene un formato válido.";
    } else {
        $sql = "INSERT INTO soporte_mensajes
                (id_usuario, nombre, email, tipo, asunto, mensaje, estado)
                VALUES
                (:id_usuario, :nombre, :email, :tipo, :asunto, :mensaje, 'pendiente')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "id_usuario" => $id_usuario,
            "nombre" => $nombre,
            "email" => $email,
            "tipo" => $tipo,
            "asunto" => $asunto,
            "mensaje" => $mensaje
        ]);

        $mensajeExito = "Tu mensaje fue enviado correctamente. Será revisado por soporte.";

        $tipo = "";
        $asunto = "";
        $mensaje = "";
    }
}

include "includes/header.php";
?>

<main class="container">

    <section class="guide-page account-card">
        <h2>Soporte al Usuario</h2>

        <p class="section-text">
            Usa este formulario para reportar problemas, enviar dudas o compartir sugerencias relacionadas con Zero Glitch.
        </p>

        <?php if (!empty($mensajeExito)): ?>
            <p class="admin-message">
                <?php echo htmlspecialchars($mensajeExito); ?>
            </p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>

            <div class="form-group">
                <label for="nombre">Nombre *</label>
                <input 
                    type="text"
                    id="nombre"
                    name="nombre"
                    placeholder="Escribe tu nombre"
                    value="<?php echo htmlspecialchars($nombre); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="email">Correo electrónico</label>
                <input 
                    type="email"
                    id="email"
                    name="email"
                    placeholder="correo@ejemplo.com"
                    value="<?php echo htmlspecialchars($email); ?>"
                >
                <p class="form-help">
                    Es opcional, pero puede servir si se necesita dar seguimiento.
                </p>
            </div>

            <div class="form-group">
                <label for="tipo">Tipo de mensaje *</label>
                <select id="tipo" name="tipo" required>
                    <option value="">Selecciona una opción</option>
                    <option value="Problema con cuenta" <?php echo ($tipo === "Problema con cuenta") ? "selected" : ""; ?>>
                        Problema con cuenta
                    </option>
                    <option value="Error en guía" <?php echo ($tipo === "Error en guía") ? "selected" : ""; ?>>
                        Error en una guía
                    </option>
                    <option value="Problema técnico" <?php echo ($tipo === "Problema técnico") ? "selected" : ""; ?>>
                        Problema técnico
                    </option>
                    <option value="Sugerencia" <?php echo ($tipo === "Sugerencia") ? "selected" : ""; ?>>
                        Sugerencia
                    </option>
                    <option value="Otro" <?php echo ($tipo === "Otro") ? "selected" : ""; ?>>
                        Otro
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label for="asunto">Asunto *</label>
                <input 
                    type="text"
                    id="asunto"
                    name="asunto"
                    placeholder="Ejemplo: No puedo enviar una guía"
                    value="<?php echo htmlspecialchars($asunto); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="mensaje">Mensaje *</label>
                <textarea 
                    id="mensaje"
                    name="mensaje"
                    rows="8"
                    placeholder="Describe tu duda, problema o sugerencia..."
                    required
                ><?php echo htmlspecialchars($mensaje); ?></textarea>
            </div>

            <button type="submit" class="btn">
                Enviar mensaje
            </button>

        </form>
    </section>

</main>

<?php include "includes/footer.php"; ?>