<?php
require_once __DIR__ . "/../includes/seguridad.php";
if (!isset($_SESSION["admin_id"]) || ($_SESSION["admin_rol"] ?? "") !== "admin") {
    header("Location: index.php");
    exit;
}

require_once "../config/db.php";

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $id_mensaje = filter_input(INPUT_POST, "id_mensaje", FILTER_VALIDATE_INT);

    if ($id_mensaje) {
        if ($accion === "atender") {
            $sql = "UPDATE soporte_mensajes 
                    SET estado = 'atendido' 
                    WHERE id_mensaje = :id_mensaje";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_mensaje" => $id_mensaje
            ]);

            $mensaje = "Mensaje marcado como atendido.";
        }

        if ($accion === "pendiente") {
            $sql = "UPDATE soporte_mensajes 
                    SET estado = 'pendiente' 
                    WHERE id_mensaje = :id_mensaje";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_mensaje" => $id_mensaje
            ]);

            $mensaje = "Mensaje marcado como pendiente.";
        }

        if ($accion === "eliminar") {
            $sql = "DELETE FROM soporte_mensajes 
                    WHERE id_mensaje = :id_mensaje";

            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                "id_mensaje" => $id_mensaje
            ]);

            $mensaje = "Mensaje eliminado correctamente.";
        }
    } else {
        $mensaje = "No se pudo procesar el mensaje.";
    }
}

$sqlMensajes = "
    SELECT 
        soporte_mensajes.*,
        usuarios.usuario AS usuario_registrado
    FROM soporte_mensajes
    LEFT JOIN usuarios ON soporte_mensajes.id_usuario = usuarios.id_usuario
    ORDER BY 
        CASE 
            WHEN soporte_mensajes.estado = 'pendiente' THEN 1
            WHEN soporte_mensajes.estado = 'atendido' THEN 2
            ELSE 3
        END,
        soporte_mensajes.fecha_creacion DESC
";

$mensajes = $pdo->query($sqlMensajes)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Soporte - Zero Glitch</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=12">
</head>
<body>

<main class="container">

    <section class="guide-page">
        <h2>Soporte al Usuario</h2>

        <p class="section-text">
            Revisa los mensajes enviados por usuarios o visitantes. Puedes marcarlos como atendidos, regresarlos a pendiente o eliminarlos.
        </p>

        <?php if (!empty($mensaje)): ?>
            <p class="admin-message">
                <?php echo htmlspecialchars($mensaje); ?>
            </p>
        <?php endif; ?>

        <a class="btn secondary-btn" href="dashboard.php">
            Volver al dashboard
        </a>
    </section>

    <section class="section">
        <h2>Mensajes recibidos</h2>

        <?php if (count($mensajes) > 0): ?>

            <div class="admin-table">
                <table>
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Tipo</th>
                            <th>Asunto</th>
                            <th>Mensaje</th>
                            <th>Usuario</th>
                            <th>Estado</th>
                            <th>Fecha</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($mensajes as $msg): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($msg["nombre"]); ?></td>

                                <td>
                                    <?php echo !empty($msg["email"]) ? htmlspecialchars($msg["email"]) : "Sin correo"; ?>
                                </td>

                                <td><?php echo htmlspecialchars($msg["tipo"]); ?></td>

                                <td><?php echo htmlspecialchars($msg["asunto"]); ?></td>

                                <td>
                                    <?php echo nl2br(htmlspecialchars($msg["mensaje"])); ?>
                                </td>

                                <td>
                                    <?php
                                        if (!empty($msg["usuario_registrado"])) {
                                            echo htmlspecialchars($msg["usuario_registrado"]);
                                        } else {
                                            echo "Visitante";
                                        }
                                    ?>
                                </td>

                                <td>
                                    <?php
                                        $estado = $msg["estado"] ?? "pendiente";
                                        $claseEstado = "status-pending";

                                        if ($estado === "atendido") {
                                            $claseEstado = "status-active";
                                        }
                                    ?>

                                    <span class="status-badge <?php echo $claseEstado; ?>">
                                        <?php echo htmlspecialchars($estado); ?>
                                    </span>
                                </td>

                                <td><?php echo htmlspecialchars($msg["fecha_creacion"]); ?></td>

                                <td>
                                    <div class="admin-actions">

                                        <?php if (($msg["estado"] ?? "") !== "atendido"): ?>
                                            <form method="POST" class="inline-form">
<?php echo csrf_campo(); ?>
                                                <input type="hidden" name="accion" value="atender">
                                                <input type="hidden" name="id_mensaje" value="<?php echo $msg["id_mensaje"]; ?>">
                                                <button type="submit" class="btn btn-approve">
                                                    Atendido
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (($msg["estado"] ?? "") !== "pendiente"): ?>
                                            <form method="POST" class="inline-form">
<?php echo csrf_campo(); ?>
                                                <input type="hidden" name="accion" value="pendiente">
                                                <input type="hidden" name="id_mensaje" value="<?php echo $msg["id_mensaje"]; ?>">
                                                <button type="submit" class="btn btn-reject">
                                                    Pendiente
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" class="inline-form" onsubmit="return confirm('¿Seguro que deseas eliminar este mensaje?');">
<?php echo csrf_campo(); ?>
                                            <input type="hidden" name="accion" value="eliminar">
                                            <input type="hidden" name="id_mensaje" value="<?php echo $msg["id_mensaje"]; ?>">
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
                Todavía no hay mensajes de soporte.
            </p>

        <?php endif; ?>
    </section>

</main>

</body>
</html>