<?php
require_once __DIR__ . "/../includes/seguridad.php";
if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_rol"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

require_once "../config/db.php";

$mensaje = "";
$juegoEditar = null;

// Agregar, actualizar o eliminar juego
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";

    if ($accion === "agregar") {
        $nombre = trim($_POST["nombre"]);
        $plataforma = trim($_POST["plataforma"]);
        $genero = trim($_POST["genero"]);
        $descripcion = trim($_POST["descripcion"]);
        $imagen = trim($_POST["imagen"]);

        if ($nombre !== "" && $plataforma !== "") {
            $sql = "INSERT INTO juegos (nombre, plataforma, genero, descripcion, imagen)
                    VALUES (:nombre, :plataforma, :genero, :descripcion, :imagen)";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "nombre" => $nombre,
                "plataforma" => $plataforma,
                "genero" => $genero,
                "descripcion" => $descripcion,
                "imagen" => $imagen
            ]);

            $mensaje = "Juego agregado correctamente.";
        } else {
            $mensaje = "El nombre y la plataforma son obligatorios.";
        }
    }

    if ($accion === "actualizar") {
        $id_juego = filter_input(INPUT_POST, "id_juego", FILTER_VALIDATE_INT);
        $nombre = trim($_POST["nombre"]);
        $plataforma = trim($_POST["plataforma"]);
        $genero = trim($_POST["genero"]);
        $descripcion = trim($_POST["descripcion"]);
        $imagen = trim($_POST["imagen"]);

        if ($id_juego && $nombre !== "" && $plataforma !== "") {
            $sql = "UPDATE juegos
                    SET nombre = :nombre,
                        plataforma = :plataforma,
                        genero = :genero,
                        descripcion = :descripcion,
                        imagen = :imagen
                    WHERE id_juego = :id_juego";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "nombre" => $nombre,
                "plataforma" => $plataforma,
                "genero" => $genero,
                "descripcion" => $descripcion,
                "imagen" => $imagen,
                "id_juego" => $id_juego
            ]);

            $mensaje = "Juego actualizado correctamente.";
        } else {
            $mensaje = "No se pudo actualizar el juego.";
        }
    }

    if ($accion === "eliminar") {
        $id_juego = filter_input(INPUT_POST, "id_juego", FILTER_VALIDATE_INT);

        if ($id_juego) {
            $sql = "DELETE FROM juegos WHERE id_juego = :id_juego";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_juego" => $id_juego
            ]);

            $mensaje = "Juego eliminado correctamente.";
        } else {
            $mensaje = "No se pudo eliminar el juego.";
        }
    }
}

// Cargar datos para editar
if (isset($_GET["editar"])) {
    $id_editar = filter_input(INPUT_GET, "editar", FILTER_VALIDATE_INT);

    if ($id_editar) {
        $sql = "SELECT * FROM juegos WHERE id_juego = :id_juego";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "id_juego" => $id_editar
        ]);

        $juegoEditar = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

$juegos = $pdo->query("SELECT * FROM juegos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administrar juegos - Zero Glitch</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<main class="container">

    <section class="guide-detail">
        <h2>
            <?php echo $juegoEditar ? "Editar juego" : "Administrar juegos"; ?>
        </h2>

        <p class="section-text">
            Agrega, edita o elimina juegos del portal Zero Glitch.
        </p>

        <?php if ($mensaje): ?>
            <p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>

            <?php if ($juegoEditar): ?>
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id_juego" value="<?php echo $juegoEditar['id_juego']; ?>">
            <?php else: ?>
                <input type="hidden" name="accion" value="agregar">
            <?php endif; ?>

            <input 
                type="text" 
                name="nombre" 
                placeholder="Nombre del juego" 
                required
                value="<?php echo htmlspecialchars($juegoEditar['nombre'] ?? ''); ?>"
            >

            <input 
                type="text" 
                name="plataforma" 
                placeholder="Plataforma" 
                required
                value="<?php echo htmlspecialchars($juegoEditar['plataforma'] ?? ''); ?>"
            >

            <input 
                type="text" 
                name="genero" 
                placeholder="Género"
                value="<?php echo htmlspecialchars($juegoEditar['genero'] ?? ''); ?>"
            >

            <textarea name="descripcion" placeholder="Descripción del juego"><?php echo htmlspecialchars($juegoEditar['descripcion'] ?? ''); ?></textarea>

            <input 
                type="text" 
                name="imagen" 
                placeholder="Nombre de imagen, ejemplo: hollow-knight.jpg"
                value="<?php echo htmlspecialchars($juegoEditar['imagen'] ?? ''); ?>"
            >

            <?php if ($juegoEditar && !empty($juegoEditar["imagen"])): ?>
                <?php
                    $rutaPreview = "../assets/img/juegos/" . $juegoEditar["imagen"];
                ?>

                <?php if (file_exists($rutaPreview)): ?>
                    <div class="admin-image-preview">
                        <p>Vista previa:</p>
                        <img src="<?php echo htmlspecialchars($rutaPreview); ?>" alt="<?php echo htmlspecialchars($juegoEditar["nombre"]); ?>">
                    </div>
                <?php else: ?>
                    <p class="section-text">La imagen escrita no se encontró en assets/img/juegos/</p>
                <?php endif; ?>
            <?php endif; ?>

            <button type="submit" class="btn">
                <?php echo $juegoEditar ? "Actualizar juego" : "Agregar juego"; ?>
            </button>

            <?php if ($juegoEditar): ?>
                <a class="btn secondary-btn" href="juegos.php">Cancelar edición</a>
            <?php endif; ?>
        </form>

        <a class="btn secondary-btn" href="dashboard.php">Volver al dashboard</a>
    </section>

    <section class="section">
        <h2>Juegos registrados</h2>

        <div class="admin-table">
            <table>
                <thead>
                    <tr>
                        <th>Portada</th>
                        <th>Juego</th>
                        <th>Plataforma</th>
                        <th>Género</th>
                        <th>Imagen</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($juegos as $juego): ?>
                        <tr>
                            <td>
                                <?php
                                    $rutaImagen = "../assets/img/juegos/" . $juego["imagen"];
                                ?>

                                <?php if (!empty($juego["imagen"]) && file_exists($rutaImagen)): ?>
                                    <img 
                                        class="admin-thumb" 
                                        src="<?php echo htmlspecialchars($rutaImagen); ?>" 
                                        alt="<?php echo htmlspecialchars($juego["nombre"]); ?>"
                                    >
                                <?php else: ?>
                                    <span class="no-image">Sin imagen</span>
                                <?php endif; ?>
                            </td>

                            <td><?php echo htmlspecialchars($juego["nombre"]); ?></td>
                            <td><?php echo htmlspecialchars($juego["plataforma"]); ?></td>
                            <td><?php echo htmlspecialchars($juego["genero"]); ?></td>
                            <td><?php echo htmlspecialchars($juego["imagen"]); ?></td>

                            <td>
                                <a class="btn secondary-btn" href="juegos.php?editar=<?php echo $juego['id_juego']; ?>">
                                    Editar
                                </a>

                                <form method="POST" class="inline-form" onsubmit="return confirm('¿Seguro que deseas eliminar este juego? También se eliminarán sus guías.');">
<?php echo csrf_campo(); ?>
                                    <input type="hidden" name="accion" value="eliminar">
                                    <input type="hidden" name="id_juego" value="<?php echo $juego['id_juego']; ?>">
                                    <button type="submit" class="btn btn-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>