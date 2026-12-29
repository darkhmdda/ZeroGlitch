<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
require_once "includes/subidas.php";

$id_usuario = zg_exigir_sesion();
$id_guia = (int) ($_GET["id"] ?? 0);

$juegos = $pdo->query("SELECT id_juego, nombre FROM juegos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$tipos = ["Logros", "Consejos", "Coleccionables", "Historia", "Build", "General"];
$dificultades = ["Fácil", "Media", "Difícil"];

$campos = ["id_juego", "id_categoria", "titulo", "tipo", "descripcion_corta", "contenido", "ubicacion", "dificultad", "video_url"];
$g = array_fill_keys($campos, "") + ["imagen" => "", "estado" => ""];

if ($id_guia) {
    // Solo el autor puede editar su guia
    $s = $pdo->prepare("SELECT * FROM guias WHERE id_guia = ? AND id_usuario = ?");
    $s->execute([$id_guia, $id_usuario]);
    $g = $s->fetch(PDO::FETCH_ASSOC);
    if (!$g) {
        header("Location: mis-guias.php");
        exit;
    }
}

$mensaje = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    foreach ($campos as $c) {
        $g[$c] = trim($_POST[$c] ?? "");
    }
    try {
        foreach (["id_juego", "id_categoria", "titulo", "tipo", "descripcion_corta", "contenido", "dificultad"] as $c) {
            if ($g[$c] === "") {
                throw new RuntimeException("Completa todos los campos obligatorios.");
            }
        }
        if (!in_array((int) $g["id_juego"], array_map("intval", array_column($juegos, "id_juego")), true)
            || !in_array((int) $g["id_categoria"], array_map("intval", array_column($categorias, "id_categoria")), true)) {
            throw new RuntimeException("El juego o la categoría no existen.");
        }
        if ($g["video_url"] !== "" && !enlace_valido($g["video_url"])) {
            throw new RuntimeException("El enlace del video debe empezar con http:// o https://");
        }
        $g["imagen"] = zg_guardar_imagen($_FILES["portada"] ?? null) ?? $g["imagen"];
        $g["estado"] = zg_es_admin() ? "aprobada" : "pendiente";

        $valores = [];
        foreach (array_merge($campos, ["imagen", "estado"]) as $c) {
            $valores[$c] = $g[$c];
        }
        $valores["titulo"] = mb_substr($valores["titulo"], 0, 150);
        $valores["descripcion_corta"] = mb_substr($valores["descripcion_corta"], 0, 255);

        $col = $pdo->query("SHOW COLUMNS FROM guias LIKE 'contenido'")->fetch(PDO::FETCH_ASSOC);
        if (strtolower($col["Type"]) === "text") {
            $pdo->exec("ALTER TABLE guias MODIFY contenido MEDIUMTEXT NOT NULL");
        }

        if ($id_guia) {
            $set = implode(", ", array_map(fn($c) => "$c = :$c", array_keys($valores)));
            $pdo->prepare("UPDATE guias SET $set WHERE id_guia = :id AND id_usuario = :autor")
                ->execute($valores + ["id" => $id_guia, "autor" => $id_usuario]);
            if (!zg_es_admin()) {
                // Al aprobarse otra vez se vuelve a avisar
                $pdo->prepare("DELETE FROM guias_notificadas WHERE id_guia = ?")->execute([$id_guia]);
            }
            $mensaje = zg_es_admin() ? "Cambios guardados." : "Cambios guardados. La guía vuelve a revisión antes de publicarse.";
        } else {
            $valores["id_usuario"] = $id_usuario;
            $cols = implode(", ", array_keys($valores));
            $pdo->prepare("INSERT INTO guias ($cols) VALUES (:" . implode(", :", array_keys($valores)) . ")")->execute($valores);
            $mensaje = zg_es_admin() ? "Guía publicada." : "Tu guía fue enviada. Quedará pendiente de revisión.";
            $g = array_fill_keys($campos, "") + ["imagen" => "", "estado" => ""];
        }
    } catch (RuntimeException $e) {
        $error = $e->getMessage();
    }
}

function opciones($lista, $valor, $texto, $actual) {
    foreach ($lista as $o) {
        $v = $valor === null ? $o : $o[$valor];
        $t = $texto === null ? $o : $o[$texto];
        echo '<option value="' . htmlspecialchars($v) . '"' . ((string) $v === (string) $actual ? " selected" : "") . ">"
            . htmlspecialchars($t) . "</option>";
    }
}
// Conserva la dificultad o el tipo que ya tuviera la guia
if ($g["dificultad"] && !in_array($g["dificultad"], $dificultades, true)) $dificultades[] = $g["dificultad"];
if ($g["tipo"] && !in_array($g["tipo"], $tipos, true)) $tipos[] = $g["tipo"];

include "includes/header.php";
?>
<main class="container">
    <section class="guide-page account-card editor-page">
        <h2><?php echo $id_guia ? "Editar guía" : "Crear nueva guía"; ?></h2>
        <?php if ($mensaje): ?><p class="admin-message"><?php echo htmlspecialchars($mensaje); ?> <a href="mis-guias.php">Ver mis guías</a></p><?php endif; ?>
        <?php if ($error): ?><p class="error-message"><?php echo htmlspecialchars($error); ?></p><?php endif; ?>

        <form method="POST" class="admin-form" enctype="multipart/form-data">
<?php echo csrf_campo(); ?>
            <div class="form-group"><label for="titulo">Título de la guía</label>
                <input type="text" id="titulo" name="titulo" maxlength="150" value="<?php echo htmlspecialchars($g["titulo"]); ?>" required></div>
            <div class="form-grid">
                <div class="form-group"><label for="id_juego">Juego</label>
                    <select name="id_juego" id="id_juego" required><option value="">Selecciona</option><?php opciones($juegos, "id_juego", "nombre", $g["id_juego"]); ?></select>
                    <p class="form-help">¿No está? <a href="proponer-juego.php">Proponer juego</a></p></div>
                <div class="form-group"><label for="id_categoria">Categoría</label>
                    <select name="id_categoria" id="id_categoria" required><option value="">Selecciona</option><?php opciones($categorias, "id_categoria", "nombre", $g["id_categoria"]); ?></select></div>
                <div class="form-group"><label for="tipo">Tipo</label>
                    <select name="tipo" id="tipo" required><option value="">Selecciona</option><?php opciones($tipos, null, null, $g["tipo"]); ?></select></div>
                <div class="form-group"><label for="dificultad">Dificultad</label>
                    <select name="dificultad" id="dificultad" required><option value="">Selecciona</option><?php opciones($dificultades, null, null, $g["dificultad"]); ?></select></div>
            </div>
            <div class="form-group"><label for="descripcion_corta">Descripción corta</label>
                <input type="text" id="descripcion_corta" name="descripcion_corta" maxlength="255" value="<?php echo htmlspecialchars($g["descripcion_corta"]); ?>" required></div>
            <div class="form-group"><label for="portada">Portada (máx. 2 MB)</label>
                <?php if ($g["imagen"]): ?><img class="portada-previa" src="assets/img/guias/<?php echo htmlspecialchars($g["imagen"]); ?>" alt="Portada actual"><?php endif; ?>
                <input type="file" id="portada" name="portada" accept="image/jpeg,image/png,image/gif,image/webp"></div>
            <div class="form-group"><label for="contenido">Contenido</label>
                <textarea id="contenido" name="contenido" data-editor required><?php echo htmlspecialchars($g["contenido"]); ?></textarea></div>
            <div class="form-group"><label for="ubicacion">Ubicación en el juego (opcional)</label>
                <input type="text" id="ubicacion" name="ubicacion" maxlength="255" value="<?php echo htmlspecialchars($g["ubicacion"]); ?>"></div>
            <div class="form-group"><label for="video_url">Video (opcional)</label>
                <input type="url" id="video_url" name="video_url" maxlength="255" value="<?php echo htmlspecialchars($g["video_url"]); ?>"></div>
            <button type="submit" class="btn"><?php echo $id_guia ? "Guardar cambios" : "Publicar guía"; ?></button>
        </form>
    </section>
</main>
<script src="assets/js/editor.js?v=1"></script>
<?php include "includes/footer.php"; ?>
