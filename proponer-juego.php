<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

if (!isset($_SESSION["usuario_id"]) || ($_SESSION["usuario_rol"] ?? "") !== "usuario") {
    header("Location: login.php");
    exit;
}

$id_usuario = $_SESSION["usuario_id"];

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $plataforma = trim($_POST["plataforma"] ?? "");
    $genero = trim($_POST["genero"] ?? "");
    $descripcion = trim($_POST["descripcion"] ?? "");

    if ($nombre === "") {
        $error = "El nombre del juego es obligatorio.";
    } else {
        $sql = "INSERT INTO juegos_sugeridos 
                (id_usuario, nombre, plataforma, genero, descripcion, estado)
                VALUES 
                (:id_usuario, :nombre, :plataforma, :genero, :descripcion, 'pendiente')";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "id_usuario" => $id_usuario,
            "nombre" => $nombre,
            "plataforma" => $plataforma,
            "genero" => $genero,
            "descripcion" => $descripcion
        ]);

        $mensaje = "Tu propuesta de juego fue enviada correctamente. Quedará pendiente de revisión.";

        $nombre = "";
        $plataforma = "";
        $genero = "";
        $descripcion = "";
    }
}
?>

<?php include "includes/header.php"; ?>

<main class="container">
    <section class="guide-page account-card">
        <h2>Proponer nuevo juego</h2>

        <p class="section-text">
            Si no encuentras un juego en Zero Glitch, puedes proponerlo para que sea revisado por un administrador.
        </p>

        <?php if (!empty($mensaje)): ?>
            <p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p class="error-message"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>

            <div class="form-group">
                <label for="nombre">Nombre del juego</label>
                <input 
                    type="text"
                    id="nombre"
                    name="nombre"
                    placeholder="Ejemplo: Celeste, Terraria, Cuphead..."
                    value="<?php echo htmlspecialchars($nombre ?? ""); ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="plataforma">Plataforma</label>
                <input 
                    type="text"
                    id="plataforma"
                    name="plataforma"
                    placeholder="Ejemplo: PC, Xbox, PlayStation, Nintendo Switch..."
                    value="<?php echo htmlspecialchars($plataforma ?? ""); ?>"
                >
            </div>

            <div class="form-group">
                <label for="genero">Género</label>
                <input 
                    type="text"
                    id="genero"
                    name="genero"
                    placeholder="Ejemplo: Aventura, RPG, Terror, Simulación..."
                    value="<?php echo htmlspecialchars($genero ?? ""); ?>"
                >
            </div>

            <div class="form-group">
                <label for="descripcion">Descripción del juego</label>
                <textarea 
                    id="descripcion"
                    name="descripcion"
                    rows="6"
                    placeholder="Escribe una breve descripción del juego..."
                ><?php echo htmlspecialchars($descripcion ?? ""); ?></textarea>
                <p class="form-help">Esta información ayudará al admin a revisar si el juego se agrega al portal.</p>
            </div>

            <button type="submit" class="btn">Enviar propuesta</button>

            <a class="btn secondary-btn" href="crear-guia.php">
                Volver a crear guía
            </a>

        </form>
    </section>
</main>

<?php include "includes/footer.php"; ?>