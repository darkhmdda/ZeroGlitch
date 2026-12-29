<?php
require_once __DIR__ . "/../includes/seguridad.php";
require_once "../config/db.php";
require_once "../includes/steam.php";
if (!zg_es_admin()) {
    header("Location: index.php");
    exit;
}
$mensajes = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    set_time_limit(0);
    if (($_POST["accion"] ?? "") === "completar") {
        $ids = $pdo->query("SELECT id_juego, nombre FROM juegos WHERE imagen IS NULL OR imagen = '' OR genero IS NULL OR genero IN ('', 'Sin clasificar')")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($ids as $j) {
            try {
                steam_completar_juego($pdo, $j["id_juego"]);
                $mensajes[] = [true, $j["nombre"] . ": datos completados."];
            } catch (RuntimeException $e) {
                $mensajes[] = [false, $j["nombre"] . ": " . $e->getMessage()];
            }
        }
        if (!$ids) {
            $mensajes[] = [true, "Ningún juego tiene datos incompletos."];
        }
    } else {
        $dato = trim($_POST["juego"] ?? "");
        try {
            $appid = preg_match('#^https://store\.steampowered\.com/app/(\d+)#', $dato, $m) ? (int) $m[1] : steam_buscar_juego($dato);
            if (!$appid) {
                throw new RuntimeException("No encontré ese nombre exacto. Pega el enlace de la tienda de Steam.");
            }
            $f = steam_ficha_juego($appid);
            $s = $pdo->prepare("SELECT id_juego FROM juegos WHERE LOWER(nombre) = LOWER(?)");
            $s->execute([$f["nombre"]]);
            if ($id = $s->fetchColumn()) {
                steam_completar_juego($pdo, $id, $appid);
                $mensajes[] = [true, $f["nombre"] . " ya existía; completé lo que faltaba."];
            } else {
                $pdo->prepare("INSERT INTO juegos (nombre, plataforma, genero, descripcion, imagen) VALUES (?, ?, ?, ?, ?)")
                    ->execute([$f["nombre"], $f["plataforma"], $f["genero"], $f["descripcion"], $f["imagen"]]);
                $mensajes[] = [true, $f["nombre"] . " agregado."];
            }
        } catch (RuntimeException $e) {
            $mensajes[] = [false, $e->getMessage()];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin - Juegos desde Steam</title><link rel="stylesheet" href="../assets/css/style.css"></head>
<body>
<main class="container">
    <section class="guide-detail">
        <h2>Juegos desde Steam</h2>
        <p><a class="btn secondary-btn" href="dashboard.php">Volver al panel</a> <a class="btn secondary-btn" href="../juegos.php">Ver juegos</a></p>
        <?php foreach ($mensajes as [$ok, $t]): ?><p class="<?php echo $ok ? "admin-message" : "error-message"; ?>"><?php echo htmlspecialchars($t); ?></p><?php endforeach; ?>
        <form method="POST" class="admin-form">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="juego">Nombre exacto o enlace de la tienda</label>
                <input type="text" id="juego" name="juego" required></div>
            <button type="submit" class="btn">Agregar juego</button>
        </form>
        <form method="POST">
<?php echo csrf_campo(); ?>
            <input type="hidden" name="accion" value="completar">
            <button type="submit" class="btn">Completar juegos sin género o portada</button>
        </form>
    </section>
</main>
</body>
</html>
