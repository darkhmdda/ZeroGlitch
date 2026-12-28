<?php
require_once __DIR__ . "/../includes/seguridad.php";
if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_rol"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

require_once "../config/db.php";

$mensaje = "";
$sugerenciaEditar = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $id_sugerencia = filter_input(INPUT_POST, "id_sugerencia", FILTER_VALIDATE_INT);

    if ($accion === "actualizar" && $id_sugerencia) {
        $nombre = trim($_POST["nombre"] ?? "");
        $plataforma = trim($_POST["plataforma"] ?? "");
        $genero = trim($_POST["genero"] ?? "");
        $descripcion = trim($_POST["descripcion"] ?? "");
        $estado = $_POST["estado"] ?? "pendiente";

        $estadosPermitidos = ["pendiente", "aprobada", "rechazada"];

        if (!in_array($estado, $estadosPermitidos, true)) {
            $estado = "pendiente";
        }

        if ($nombre !== "") {
            $sql = "UPDATE juegos_sugeridos
                    SET nombre = :nombre,
                        plataforma = :plataforma,
                        genero = :genero,
                        descripcion = :descripcion,
                        estado = :estado
                    WHERE id_sugerencia = :id_sugerencia";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "nombre" => $nombre,
                "plataforma" => $plataforma,
                "genero" => $genero,
                "descripcion" => $descripcion,
                "estado" => $estado,
                "id_sugerencia" => $id_sugerencia
            ]);

            $mensaje = "Sugerencia actualizada correctamente.";
        } else {
            $mensaje = "El nombre del juego es obligatorio.";
        }
    }

    if ($id_sugerencia) {

        if ($accion === "aprobar") {
            $sqlBuscar = "SELECT * FROM juegos_sugeridos WHERE id_sugerencia = :id_sugerencia";
            $stmtBuscar = $pdo->prepare($sqlBuscar);
            $stmtBuscar->execute([
                "id_sugerencia" => $id_sugerencia
            ]);

            $sugerencia = $stmtBuscar->fetch(PDO::FETCH_ASSOC);

            if ($sugerencia) {
                $sqlExiste = "SELECT id_juego FROM juegos WHERE LOWER(nombre) = LOWER(:nombre) LIMIT 1";
                $stmtExiste = $pdo->prepare($sqlExiste);
                $stmtExiste->execute([
                    "nombre" => $sugerencia["nombre"]
                ]);

                $juegoExistente = $stmtExiste->fetch(PDO::FETCH_ASSOC);

                if ($juegoExistente) {
                    $sqlUpdate = "UPDATE juegos_sugeridos 
                                  SET estado = 'aprobada' 
                                  WHERE id_sugerencia = :id_sugerencia";

                    $stmtUpdate = $pdo->prepare($sqlUpdate);
                    $stmtUpdate->execute([
                        "id_sugerencia" => $id_sugerencia
                    ]);

                    $mensaje = "Ese juego ya existía en el portal. La sugerencia quedó marcada como aprobada.";
                } else {
                    $sqlInsert = "INSERT INTO juegos 
                        (nombre, plataforma, genero, descripcion, imagen)
                        VALUES
                        (:nombre, :plataforma, :genero, :descripcion, :imagen)";

                    $stmtInsert = $pdo->prepare($sqlInsert);
                    $stmtInsert->execute([
                        "nombre" => $sugerencia["nombre"],
                        "plataforma" => $sugerencia["plataforma"],
                        "genero" => $sugerencia["genero"],
                        "descripcion" => $sugerencia["descripcion"],
                        "imagen" => ""
                    ]);

                    $sqlUpdate = "UPDATE juegos_sugeridos 
                                  SET estado = 'aprobada' 
                                  WHERE id_sugerencia = :id_sugerencia";

                    $stmtUpdate = $pdo->prepare($sqlUpdate);
                    $stmtUpdate->execute([
                        "id_sugerencia" => $id_sugerencia
                    ]);

                    $mensaje = "Juego aprobado y agregado correctamente al portal.";
                }
            } else {
                $mensaje = "No se encontró la sugerencia.";
            }
        }

        if ($accion === "rechazar") {
            $sql = "UPDATE juegos_sugeridos 
                    SET estado = 'rechazada' 
                    WHERE id_sugerencia = :id_sugerencia";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_sugerencia" => $id_sugerencia
            ]);

            $mensaje = "Sugerencia rechazada correctamente.";
        }

        if ($accion === "eliminar") {
            $sql = "DELETE FROM juegos_sugeridos 
                    WHERE id_sugerencia = :id_sugerencia";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_sugerencia" => $id_sugerencia
            ]);

            $mensaje = "Sugerencia eliminada correctamente.";
        }
    }
}

// Cargar sugerencia para editar
if (isset($_GET["editar"])) {
    $id_editar = filter_input(INPUT_GET, "editar", FILTER_VALIDATE_INT);

    if ($id_editar) {
        $sqlEditar = "SELECT * FROM juegos_sugeridos WHERE id_sugerencia = :id_sugerencia";
        $stmtEditar = $pdo->prepare($sqlEditar);
        $stmtEditar->execute([
            "id_sugerencia" => $id_editar
        ]);

        $sugerenciaEditar = $stmtEditar->fetch(PDO::FETCH_ASSOC);
    }
}

$sqlSugerencias = "
    SELECT 
        juegos_sugeridos.*,
        usuarios.usuario AS autor_usuario,
        usuarios.nombre AS autor_nombre
    FROM juegos_sugeridos
    LEFT JOIN usuarios ON juegos_sugeridos.id_usuario = usuarios.id_usuario
    ORDER BY 
        CASE 
            WHEN juegos_sugeridos.estado = 'pendiente' THEN 1
            WHEN juegos_sugeridos.estado = 'aprobada' THEN 2
            WHEN juegos_sugeridos.estado = 'rechazada' THEN 3
            ELSE 4
        END,
        juegos_sugeridos.fecha_creacion DESC
";

$sugerencias = $pdo->query($sqlSugerencias)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Juegos sugeridos - Zero Glitch</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=8">
</head>
<body>

<main class="container">

    <section class="guide-detail">
        <h2>
            <?php echo $sugerenciaEditar ? "Editar juego sugerido" : "Juegos sugeridos"; ?>
        </h2>

        <p class="section-text">
            Revisa, edita, aprueba o rechaza los juegos propuestos por los usuarios.
        </p>

        <?php if (!empty($mensaje)): ?>
            <p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <?php if ($sugerenciaEditar): ?>
            <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id_sugerencia" value="<?php echo $sugerenciaEditar["id_sugerencia"]; ?>">

                <div class="form-group">
                    <label for="nombre">Nombre del juego</label>
                    <input 
                        type="text"
                        id="nombre"
                        name="nombre"
                        value="<?php echo htmlspecialchars($sugerenciaEditar["nombre"] ?? ""); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="plataforma">Plataforma</label>
                    <input 
                        type="text"
                        id="plataforma"
                        name="plataforma"
                        value="<?php echo htmlspecialchars($sugerenciaEditar["plataforma"] ?? ""); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="genero">Género</label>
                    <input 
                        type="text"
                        id="genero"
                        name="genero"
                        value="<?php echo htmlspecialchars($sugerenciaEditar["genero"] ?? ""); ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="descripcion">Descripción</label>
                    <textarea 
                        id="descripcion"
                        name="descripcion"
                        rows="6"
                    ><?php echo htmlspecialchars($sugerenciaEditar["descripcion"] ?? ""); ?></textarea>
                </div>

                <div class="form-group">
                    <label for="estado">Estado</label>
                    <select name="estado" id="estado">
                        <option value="pendiente" <?php echo (($sugerenciaEditar["estado"] ?? "") === "pendiente") ? "selected" : ""; ?>>
                            Pendiente
                        </option>
                        <option value="aprobada" <?php echo (($sugerenciaEditar["estado"] ?? "") === "aprobada") ? "selected" : ""; ?>>
                            Aprobada
                        </option>
                        <option value="rechazada" <?php echo (($sugerenciaEditar["estado"] ?? "") === "rechazada") ? "selected" : ""; ?>>
                            Rechazada
                        </option>
                    </select>
                </div>

                <button type="submit" class="btn btn-edit">
                    Guardar cambios
                </button>

                <a class="btn secondary-btn" href="juegos-sugeridos.php">
                    Cancelar edición
                </a>
            </form>
        <?php endif; ?>

        <a class="btn secondary-btn" href="dashboard.php">
            Volver al dashboard
        </a>

        <a class="btn secondary-btn" href="juegos.php">
            Administrar juegos
        </a>
    </section>

    <section class="section">
        <h2>Lista de propuestas</h2>

        <?php if (count($sugerencias) > 0): ?>

            <div class="admin-table">
                <table>
                    <thead>
                        <tr>
                            <th>Juego</th>
                            <th>Plataforma</th>
                            <th>Género</th>
                            <th>Descripción</th>
                            <th>Usuario</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($sugerencias as $sugerencia): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($sugerencia["nombre"]); ?></td>
                                <td><?php echo htmlspecialchars($sugerencia["plataforma"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($sugerencia["genero"] ?? ""); ?></td>
                                <td><?php echo htmlspecialchars($sugerencia["descripcion"] ?? ""); ?></td>
                                <td>
                                    <?php
                                        if (!empty($sugerencia["autor_usuario"])) {
                                            echo htmlspecialchars($sugerencia["autor_usuario"]);
                                        } elseif (!empty($sugerencia["autor_nombre"])) {
                                            echo htmlspecialchars($sugerencia["autor_nombre"]);
                                        } else {
                                            echo "Sin usuario";
                                        }
                                    ?>
                                </td>
                                <td>
                                    <?php
                                        $estado = $sugerencia["estado"] ?? "pendiente";
                                        $claseEstado = "status-pending";

                                        if ($estado === "aprobada") {
                                            $claseEstado = "status-active";
                                        } elseif ($estado === "rechazada") {
                                            $claseEstado = "status-inactive";
                                        }
                                    ?>

                                    <span class="status-badge <?php echo $claseEstado; ?>">
                                        <?php echo htmlspecialchars($estado); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="admin-actions">

                                        <a class="btn btn-edit" href="juegos-sugeridos.php?editar=<?php echo $sugerencia["id_sugerencia"]; ?>">
                                            Editar
                                        </a>

                                        <?php if (($sugerencia["estado"] ?? "") !== "aprobada"): ?>
                                            <form method="POST" class="inline-form">
<?php echo csrf_campo(); ?>
                                                <input type="hidden" name="accion" value="aprobar">
                                                <input type="hidden" name="id_sugerencia" value="<?php echo $sugerencia["id_sugerencia"]; ?>">
                                                <button type="submit" class="btn btn-approve">
                                                    Aprobar
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (($sugerencia["estado"] ?? "") !== "rechazada"): ?>
                                            <form method="POST" class="inline-form">
<?php echo csrf_campo(); ?>
                                                <input type="hidden" name="accion" value="rechazar">
                                                <input type="hidden" name="id_sugerencia" value="<?php echo $sugerencia["id_sugerencia"]; ?>">
                                                <button type="submit" class="btn btn-reject">
                                                    Rechazar
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" class="inline-form" onsubmit="return confirm('¿Seguro que deseas eliminar esta sugerencia?');">
<?php echo csrf_campo(); ?>
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_sugerencia" value="<?php echo $sugerencia["id_sugerencia"]; ?>">
                                            <button type="submit" class="btn btn-delete">
                                                Eliminar
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <p class="section-text">
                Todavía no hay juegos sugeridos.
            </p>

        <?php endif; ?>
    </section>

</main>

</body>
</html>