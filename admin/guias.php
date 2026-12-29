<?php
require_once __DIR__ . "/../includes/seguridad.php";
if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_rol"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

require_once "../config/db.php";

$mensaje = "";
$guiaEditar = null;
$tagsSeleccionadosEditar = [];
$idAdmin = $_SESSION["admin_id"] ?? null;

// Función para guardar tags de una guía
function sincronizarTags($pdo, $id_guia, $tagsSeleccionados) {
    $sqlDelete = "DELETE FROM guia_tags WHERE id_guia = :id_guia";
    $stmtDelete = $pdo->prepare($sqlDelete);
    $stmtDelete->execute([
        "id_guia" => $id_guia
    ]);

    if (!empty($tagsSeleccionados)) {
        $sqlInsert = "INSERT INTO guia_tags (id_guia, id_tag) VALUES (:id_guia, :id_tag)";
        $stmtInsert = $pdo->prepare($sqlInsert);

        foreach ($tagsSeleccionados as $id_tag) {
            $stmtInsert->execute([
                "id_guia" => $id_guia,
                "id_tag" => $id_tag
            ]);
        }
    }
}

// Agregar, actualizar, eliminar, aprobar o rechazar guía
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $accion = $_POST["accion"] ?? "";
    $tagsSeleccionados = $_POST["tags"] ?? [];
    $tagsSeleccionados = array_filter(array_map("intval", $tagsSeleccionados));

    if ($accion === "agregar") {
        $id_juego = $_POST["id_juego"];
        $id_categoria = $_POST["id_categoria"];
        $titulo = trim($_POST["titulo"]);
        $tipo = trim($_POST["tipo"]);
        $descripcion_corta = trim($_POST["descripcion_corta"]);
        $contenido = trim($_POST["contenido"]);
        $ubicacion = trim($_POST["ubicacion"]);
        $dificultad = trim($_POST["dificultad"]);
        $imagen = trim($_POST["imagen"]);
        $video_url = trim($_POST["video_url"]);
        $estado = $_POST["estado"] ?? "aprobada";

        $estadosPermitidos = ["pendiente", "aprobada", "rechazada"];

        if (!in_array($estado, $estadosPermitidos, true)) {
            $estado = "aprobada";
        }

        if ($id_juego !== "" && $id_categoria !== "" && $titulo !== "" && $contenido !== "") {
            $sql = "INSERT INTO guias (
                        id_juego,
                        id_categoria,
                        id_usuario,
                        titulo,
                        tipo,
                        descripcion_corta,
                        contenido,
                        ubicacion,
                        dificultad,
                        imagen,
                        video_url,
                        estado
                    ) VALUES (
                        :id_juego,
                        :id_categoria,
                        :id_usuario,
                        :titulo,
                        :tipo,
                        :descripcion_corta,
                        :contenido,
                        :ubicacion,
                        :dificultad,
                        :imagen,
                        :video_url,
                        :estado
                    )";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_juego" => $id_juego,
                "id_categoria" => $id_categoria,
                "id_usuario" => $idAdmin,
                "titulo" => $titulo,
                "tipo" => $tipo,
                "descripcion_corta" => $descripcion_corta,
                "contenido" => $contenido,
                "ubicacion" => $ubicacion,
                "dificultad" => $dificultad,
                "imagen" => $imagen,
                "video_url" => $video_url,
                "estado" => $estado
            ]);

            $id_guia = $pdo->lastInsertId();

            sincronizarTags($pdo, $id_guia, $tagsSeleccionados);

            $mensaje = "Guía agregada correctamente.";
        } else {
            $mensaje = "Juego, categoría, título y contenido son obligatorios.";
        }
    }

    if ($accion === "actualizar") {
        $id_guia = filter_input(INPUT_POST, "id_guia", FILTER_VALIDATE_INT);
        $id_juego = $_POST["id_juego"];
        $id_categoria = $_POST["id_categoria"];
        $titulo = trim($_POST["titulo"]);
        $tipo = trim($_POST["tipo"]);
        $descripcion_corta = trim($_POST["descripcion_corta"]);
        $contenido = trim($_POST["contenido"]);
        $ubicacion = trim($_POST["ubicacion"]);
        $dificultad = trim($_POST["dificultad"]);
        $imagen = trim($_POST["imagen"]);
        $video_url = trim($_POST["video_url"]);
        $estado = $_POST["estado"] ?? "pendiente";

        $estadosPermitidos = ["pendiente", "aprobada", "rechazada"];

        if (!in_array($estado, $estadosPermitidos, true)) {
            $estado = "pendiente";
        }

        if ($id_guia && $id_juego !== "" && $id_categoria !== "" && $titulo !== "" && $contenido !== "") {
            $sql = "UPDATE guias
                    SET id_juego = :id_juego,
                        id_categoria = :id_categoria,
                        titulo = :titulo,
                        tipo = :tipo,
                        descripcion_corta = :descripcion_corta,
                        contenido = :contenido,
                        ubicacion = :ubicacion,
                        dificultad = :dificultad,
                        imagen = :imagen,
                        video_url = :video_url,
                        estado = :estado
                    WHERE id_guia = :id_guia";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_juego" => $id_juego,
                "id_categoria" => $id_categoria,
                "titulo" => $titulo,
                "tipo" => $tipo,
                "descripcion_corta" => $descripcion_corta,
                "contenido" => $contenido,
                "ubicacion" => $ubicacion,
                "dificultad" => $dificultad,
                "imagen" => $imagen,
                "video_url" => $video_url,
                "estado" => $estado,
                "id_guia" => $id_guia
            ]);

            sincronizarTags($pdo, $id_guia, $tagsSeleccionados);

            $mensaje = "Guía actualizada correctamente.";
        } else {
            $mensaje = "No se pudo actualizar la guía.";
        }
    }

    if ($accion === "eliminar") {
        $id_guia = filter_input(INPUT_POST, "id_guia", FILTER_VALIDATE_INT);

        if ($id_guia) {
            $sql = "DELETE FROM guias WHERE id_guia = :id_guia";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_guia" => $id_guia
            ]);

            $mensaje = "Guía eliminada correctamente.";
        } else {
            $mensaje = "No se pudo eliminar la guía.";
        }
    }

    if ($accion === "aprobar") {
        $id_guia = filter_input(INPUT_POST, "id_guia", FILTER_VALIDATE_INT);

        if ($id_guia) {
            $sql = "UPDATE guias SET estado = 'aprobada' WHERE id_guia = :id_guia";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_guia" => $id_guia
            ]);

            $mensaje = "Guía aprobada correctamente.";
        } else {
            $mensaje = "No se pudo aprobar la guía.";
        }
    }

    if ($accion === "rechazar") {
        $id_guia = filter_input(INPUT_POST, "id_guia", FILTER_VALIDATE_INT);

        if ($id_guia) {
            $sql = "UPDATE guias SET estado = 'rechazada' WHERE id_guia = :id_guia";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_guia" => $id_guia
            ]);

            $mensaje = "Guía rechazada correctamente.";
        } else {
            $mensaje = "No se pudo rechazar la guía.";
        }
    }
}

// Cargar datos para editar
if (isset($_GET["editar"])) {
    $id_editar = filter_input(INPUT_GET, "editar", FILTER_VALIDATE_INT);

    if ($id_editar) {
        $sql = "SELECT * FROM guias WHERE id_guia = :id_guia";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "id_guia" => $id_editar
        ]);

        $guiaEditar = $stmt->fetch(PDO::FETCH_ASSOC);

        $sqlTagsEditar = "SELECT id_tag FROM guia_tags WHERE id_guia = :id_guia";
        $stmtTagsEditar = $pdo->prepare($sqlTagsEditar);
        $stmtTagsEditar->execute([
            "id_guia" => $id_editar
        ]);

        $tagsSeleccionadosEditar = $stmtTagsEditar->fetchAll(PDO::FETCH_COLUMN);
    }
}

// Obtener juegos
$juegos = $pdo->query("SELECT * FROM juegos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

// Obtener categorías
$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

// Obtener tags
$tags = $pdo->query("SELECT * FROM tags ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);

// Obtener guías registradas
$sqlGuias = "
    SELECT 
        guias.id_guia,
        guias.titulo,
        guias.dificultad,
        guias.estado,
        juegos.nombre AS juego,
        categorias.nombre AS categoria,
        usuarios.usuario AS autor_usuario,
        usuarios.nombre AS autor_nombre
    FROM guias
    INNER JOIN juegos ON guias.id_juego = juegos.id_juego
    INNER JOIN categorias ON guias.id_categoria = categorias.id_categoria
    LEFT JOIN usuarios ON guias.id_usuario = usuarios.id_usuario
    ORDER BY 
        CASE 
            WHEN guias.estado = 'pendiente' THEN 1
            WHEN guias.estado = 'aprobada' THEN 2
            WHEN guias.estado = 'rechazada' THEN 3
            ELSE 4
        END,
        guias.fecha_creacion DESC
";

$guias = $pdo->query($sqlGuias)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administrar guías - Zero Glitch</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=6">
</head>
<body>

<main class="container">

    <section class="guide-detail">
        <h2>
            <?php echo $guiaEditar ? "Editar guía" : "Administrar guías"; ?>
        </h2>

        <p class="section-text">
            Agrega, edita, elimina, aprueba o rechaza guías del portal Zero Glitch.
        </p>

        <?php if ($mensaje): ?>
            <p class="admin-message"><?php echo htmlspecialchars($mensaje); ?></p>
        <?php endif; ?>

        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>

            <?php if ($guiaEditar): ?>
                <input type="hidden" name="accion" value="actualizar">
                <input type="hidden" name="id_guia" value="<?php echo $guiaEditar['id_guia']; ?>">
            <?php else: ?>
                <input type="hidden" name="accion" value="agregar">
            <?php endif; ?>

            <select name="id_juego" required>
                <option value="">Selecciona un juego</option>
                <?php foreach ($juegos as $juego): ?>
                    <option 
                        value="<?php echo $juego["id_juego"]; ?>"
                        <?php echo (($guiaEditar["id_juego"] ?? "") == $juego["id_juego"]) ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars($juego["nombre"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="id_categoria" required>
                <option value="">Selecciona una categoría</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option 
                        value="<?php echo $categoria["id_categoria"]; ?>"
                        <?php echo (($guiaEditar["id_categoria"] ?? "") == $categoria["id_categoria"]) ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars($categoria["nombre"]); ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <input 
                type="text" 
                name="titulo" 
                placeholder="Título de la guía" 
                required
                value="<?php echo htmlspecialchars($guiaEditar['titulo'] ?? ''); ?>"
            >

            <input 
                type="text" 
                name="tipo" 
                placeholder="Tipo, ejemplo: Logros, Mapa, Estrategia"
                value="<?php echo htmlspecialchars($guiaEditar['tipo'] ?? ''); ?>"
            >

            <input 
                type="text" 
                name="descripcion_corta" 
                placeholder="Descripción corta"
                value="<?php echo htmlspecialchars($guiaEditar['descripcion_corta'] ?? ''); ?>"
            >

            <div class="form-group">
    <label for="contenido">Contenido de la guía</label>

    <textarea 
        id="contenido"
        name="contenido" 
        placeholder="Contenido completo de la guía"
        required
    ><?php echo htmlspecialchars($guiaEditar['contenido'] ?? ''); ?></textarea>
<p class="form-help">Para ocultar spoilers: &lt;details&gt;&lt;summary&gt;Jefe final&lt;/summary&gt;&lt;p&gt;Texto oculto&lt;/p&gt;&lt;/details&gt;</p>

    <div class="html-help">
        <p>
            Puedes usar formato básico:
            <code>&lt;h2&gt;</code>,
            <code>&lt;h3&gt;</code>,
            <code>&lt;p&gt;</code>,
            <code>&lt;strong&gt;</code>,
            <code>&lt;ul&gt;</code>,
            <code>&lt;li&gt;</code>
        </p>

        <p class="form-help">
            Ejemplo: &lt;h2&gt;Pasos&lt;/h2&gt; &lt;ul&gt;&lt;li&gt;Paso 1&lt;/li&gt;&lt;/ul&gt;
        </p>
    </div>
</div>

            <input 
                type="text" 
                name="ubicacion" 
                placeholder="Ubicación, ejemplo: Hallownest, Pueblo Pelícano"
                value="<?php echo htmlspecialchars($guiaEditar['ubicacion'] ?? ''); ?>"
            >

            <select name="dificultad">
                <option value="">Selecciona dificultad</option>
                <option value="Fácil" <?php echo (($guiaEditar["dificultad"] ?? "") === "Fácil") ? "selected" : ""; ?>>Fácil</option>
                <option value="Media" <?php echo (($guiaEditar["dificultad"] ?? "") === "Media") ? "selected" : ""; ?>>Media</option>
                <option value="Alta" <?php echo (($guiaEditar["dificultad"] ?? "") === "Alta") ? "selected" : ""; ?>>Alta</option>
                <option value="Difícil" <?php echo (($guiaEditar["dificultad"] ?? "") === "Difícil") ? "selected" : ""; ?>>Difícil</option>
            </select>

            <input 
                type="text" 
                name="imagen" 
                placeholder="Nombre de imagen, ejemplo: hollow-100.jpg"
                value="<?php echo htmlspecialchars($guiaEditar['imagen'] ?? ''); ?>"
            >

            <?php if ($guiaEditar && !empty($guiaEditar["imagen"])): ?>
                <?php
                    $rutaPreviewGuia = "../assets/img/guias/" . $guiaEditar["imagen"];
                ?>

                <?php if (file_exists($rutaPreviewGuia)): ?>
                    <div class="admin-image-preview">
                        <p>Vista previa:</p>
                        <img 
                            src="<?php echo htmlspecialchars($rutaPreviewGuia); ?>" 
                            alt="<?php echo htmlspecialchars($guiaEditar["titulo"]); ?>"
                        >
                    </div>
                <?php else: ?>
                    <p class="section-text">
                        La imagen escrita no se encontró en assets/img/guias/
                    </p>
                <?php endif; ?>
            <?php endif; ?>

            <input 
                type="text" 
                name="video_url" 
                placeholder="URL de video, opcional"
                value="<?php echo htmlspecialchars($guiaEditar['video_url'] ?? ''); ?>"
            >

            <select name="estado">
                <option value="pendiente" <?php echo (($guiaEditar["estado"] ?? "aprobada") === "pendiente") ? "selected" : ""; ?>>
                    Pendiente
                </option>
                <option value="aprobada" <?php echo (($guiaEditar["estado"] ?? "aprobada") === "aprobada") ? "selected" : ""; ?>>
                    Aprobada
                </option>
                <option value="rechazada" <?php echo (($guiaEditar["estado"] ?? "aprobada") === "rechazada") ? "selected" : ""; ?>>
                    Rechazada
                </option>
            </select>

            <div class="tag-selector">
                <p>Etiquetas de la guía:</p>

                <div class="tag-options">
                    <?php foreach ($tags as $tag): ?>
                        <label class="tag-check">
                            <input 
                                type="checkbox" 
                                name="tags[]" 
                                value="<?php echo $tag["id_tag"]; ?>"
                                <?php echo in_array($tag["id_tag"], $tagsSeleccionadosEditar) ? "checked" : ""; ?>
                            >
                            <span><?php echo htmlspecialchars($tag["nombre"]); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <button type="submit" class="btn">
                <?php echo $guiaEditar ? "Actualizar guía" : "Agregar guía"; ?>
            </button>

            <?php if ($guiaEditar): ?>
                <a class="btn secondary-btn" href="guias.php">Cancelar edición</a>
            <?php endif; ?>
        </form>

        <a class="btn secondary-btn" href="dashboard.php">Volver al dashboard</a>
    </section>

    <section class="section">
        <h2>Guías registradas</h2>

        <div class="admin-table">
            <table>
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Juego</th>
                        <th>Categoría</th>
                        <th>Dificultad</th>
                        <th>Autor</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($guias as $guia): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($guia["titulo"]); ?></td>
                            <td><?php echo htmlspecialchars($guia["juego"]); ?></td>
                            <td><?php echo htmlspecialchars($guia["categoria"]); ?></td>
                            <td>
                                <?php echo !empty($guia["dificultad"]) ? htmlspecialchars($guia["dificultad"]) : "No definida"; ?>
                            </td>
                            <td>
                                <?php 
                                    if (!empty($guia["autor_usuario"])) {
                                        echo htmlspecialchars($guia["autor_usuario"]);
                                    } elseif (!empty($guia["autor_nombre"])) {
                                        echo htmlspecialchars($guia["autor_nombre"]);
                                    } else {
                                        echo "Sin autor";
                                    }
                                ?>
                            </td>
                            <td>
                                <?php
                                    $estadoGuia = $guia["estado"] ?? "pendiente";
                                    $claseEstado = "status-pending";

                                    if ($estadoGuia === "aprobada") {
                                        $claseEstado = "status-active";
                                    } elseif ($estadoGuia === "rechazada") {
                                        $claseEstado = "status-inactive";
                                    }
                                ?>

                                <span class="status-badge <?php echo $claseEstado; ?>">
                                    <?php echo htmlspecialchars($estadoGuia); ?>
                                </span>
                            </td>
                            <td>
                                <div class="admin-actions">
                                    <a class="btn btn-edit" href="guias.php?editar=<?php echo $guia['id_guia']; ?>">
    Editar
</a>

                                    <?php if (($guia["estado"] ?? "") !== "aprobada"): ?>
                                        <form method="POST" class="inline-form">
<?php echo csrf_campo(); ?>
                                            <input type="hidden" name="accion" value="aprobar">
                                            <input type="hidden" name="id_guia" value="<?php echo $guia['id_guia']; ?>">
                                            <button type="submit" class="btn btn-approve">Aprobar</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if (($guia["estado"] ?? "") !== "rechazada"): ?>
                                        <form method="POST" class="inline-form">
<?php echo csrf_campo(); ?>
                                            <input type="hidden" name="accion" value="rechazar">
                                            <input type="hidden" name="id_guia" value="<?php echo $guia['id_guia']; ?>">
                                            <button type="submit" class="btn btn-reject">Rechazar</button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" class="inline-form" onsubmit="return confirm('¿Seguro que deseas eliminar esta guía?');">
<?php echo csrf_campo(); ?>
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id_guia" value="<?php echo $guia['id_guia']; ?>">
                                        <button type="submit" class="btn btn-delete">Eliminar</button>
                                    </form>
                                </div>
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