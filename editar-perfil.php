<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";

$id_usuario = null;
$tipoSesion = null;

if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin") {
    $id_usuario = $_SESSION["admin_id"];
    $tipoSesion = "admin";
} elseif (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario") {
    $id_usuario = $_SESSION["usuario_id"];
    $tipoSesion = "usuario";
} else {
    header("Location: login.php");
    exit;
}

$sql = "
    SELECT 
        id_usuario,
        nombre,
        usuario,
        email,
        foto_perfil,
        biografia,
        sitio_web
    FROM usuarios
    WHERE id_usuario = :id_usuario
    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute([
    "id_usuario" => $id_usuario
]);

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}

$errores = [];
$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST["nombre"] ?? "");
    $nombreUsuario = trim($_POST["usuario"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $biografia = trim($_POST["biografia"] ?? "");
    $sitioWeb = trim($_POST["sitio_web"] ?? "");

    $fotoPerfil = $usuario["foto_perfil"] ?? "default-avatar.png";

    if ($nombre === "") {
        $errores[] = "El nombre visible es obligatorio.";
    }

    if ($nombreUsuario === "") {
        $errores[] = "El nombre de usuario es obligatorio.";
    }

    if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = "El correo electrónico no es válido.";
    }

    if ($sitioWeb !== "" && !enlace_valido($sitioWeb)) {
        $errores[] = "El sitio web debe ser una URL válida. Ejemplo: https://tusitio.com";
    }

    $sqlExisteUsuario = "
        SELECT COUNT(*)
        FROM usuarios
        WHERE usuario = :usuario
        AND id_usuario != :id_usuario
    ";

    $stmtExisteUsuario = $pdo->prepare($sqlExisteUsuario);
    $stmtExisteUsuario->execute([
        "usuario" => $nombreUsuario,
        "id_usuario" => $id_usuario
    ]);

    if ($stmtExisteUsuario->fetchColumn() > 0) {
        $errores[] = "Ese nombre de usuario ya está en uso.";
    }

    if (isset($_FILES["foto_perfil"]) && $_FILES["foto_perfil"]["error"] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES["foto_perfil"]["error"] !== UPLOAD_ERR_OK) {
            $errores[] = "Hubo un error al subir la foto de perfil.";
        } else {
            $nombreArchivo = $_FILES["foto_perfil"]["name"];
            $tmpArchivo = $_FILES["foto_perfil"]["tmp_name"];
            $tamanoArchivo = $_FILES["foto_perfil"]["size"];

            $extension = strtolower(pathinfo($nombreArchivo, PATHINFO_EXTENSION));
            $extensionesPermitidas = ["jpg", "jpeg", "png", "webp"];

            if (!in_array($extension, $extensionesPermitidas)) {
                $errores[] = "La foto debe ser JPG, JPEG, PNG o WEBP.";
            }

            if ($tamanoArchivo > 2 * 1024 * 1024) {
                $errores[] = "La foto no debe pesar más de 2 MB.";
            }

            if (empty($errores)) {
                $tipos = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_WEBP => "webp"];
                $info = @getimagesize($tmpArchivo);

                if (!$info || !isset($tipos[$info[2]])) {
                    $errores[] = "El archivo no es una imagen válida.";
                } else {
                    $extension = $tipos[$info[2]];
                }
            }

            if (empty($errores)) {
                $carpetaDestino = "assets/img/perfiles/";

                if (!is_dir($carpetaDestino)) {
                    mkdir($carpetaDestino, 0755, true);
                }

                $nuevoNombre = "perfil_" . $id_usuario . "_" . time() . "." . $extension;
                $rutaDestino = $carpetaDestino . $nuevoNombre;

                if (move_uploaded_file($tmpArchivo, $rutaDestino)) {
                    $fotoPerfil = $nuevoNombre;
                } else {
                    $errores[] = "No se pudo guardar la foto de perfil.";
                }
            }
        }
    }

    if (empty($errores)) {
        $sqlActualizar = "
            UPDATE usuarios
            SET 
                nombre = :nombre,
                usuario = :usuario,
                email = :email,
                foto_perfil = :foto_perfil,
                biografia = :biografia,
                sitio_web = :sitio_web
            WHERE id_usuario = :id_usuario
        ";

        $stmtActualizar = $pdo->prepare($sqlActualizar);
        $stmtActualizar->execute([
            "nombre" => $nombre,
            "usuario" => $nombreUsuario,
            "email" => $email !== "" ? $email : null,
            "foto_perfil" => $fotoPerfil,
            "biografia" => $biografia !== "" ? $biografia : null,
            "sitio_web" => $sitioWeb !== "" ? $sitioWeb : null,
            "id_usuario" => $id_usuario
        ]);

        if ($tipoSesion === "admin") {
            $_SESSION["admin_nombre"] = $nombre;
        } else {
            $_SESSION["usuario_nombre"] = $nombre;
            $_SESSION["usuario_usuario"] = $nombreUsuario;
        }

        header("Location: perfil.php");
        exit;
    }
}

$fotoActual = $usuario["foto_perfil"] ?? "default-avatar.png";

if (empty($fotoActual)) {
    $fotoActual = "default-avatar.png";
}

$rutaFotoActual = "assets/img/perfiles/" . $fotoActual;

if (!file_exists($rutaFotoActual)) {
    $rutaFotoActual = "assets/img/perfiles/default-avatar.png";
}

include "includes/header.php";
?>

<main class="container">

    <section class="guide-page account-card">

        <h2>Editar perfil</h2>

        <p class="section-text">
            Actualiza tu información pública dentro de Zero Glitch.
        </p>

        <?php if (!empty($errores)): ?>
            <div class="error-box">
                <?php foreach ($errores as $error): ?>
                    <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-box edit-profile-form">
<?php echo csrf_campo(); ?>

    <div class="edit-profile-header">

        <div class="edit-profile-avatar-box">
            <img 
                class="profile-avatar" 
                src="<?php echo htmlspecialchars($rutaFotoActual); ?>" 
                alt="Foto de perfil actual"
            >
        </div>

        <div class="edit-profile-upload">
            <label>Foto de perfil</label>
            <input type="file" name="foto_perfil" accept=".jpg,.jpeg,.png,.webp">
            <p>Formatos permitidos: JPG, PNG o WEBP.</p>
        </div>

    </div>

    <div class="edit-profile-grid">

        <div class="form-group">
            <label>Nombre visible</label>
            <input 
                type="text" 
                name="nombre" 
                value="<?php echo htmlspecialchars($_POST["nombre"] ?? $usuario["nombre"]); ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label>Nombre de usuario</label>
            <input 
                type="text" 
                name="usuario" 
                value="<?php echo htmlspecialchars($_POST["usuario"] ?? $usuario["usuario"]); ?>" 
                required
            >
        </div>

        <div class="form-group">
            <label>Correo electrónico</label>
            <input 
                type="email" 
                name="email" 
                value="<?php echo htmlspecialchars($_POST["email"] ?? ($usuario["email"] ?? "")); ?>"
            >
        </div>

        <div class="form-group">
            <label>Sitio web</label>
            <input 
                type="url" 
                name="sitio_web" 
                placeholder="https://tusitio.com"
                value="<?php echo htmlspecialchars($_POST["sitio_web"] ?? ($usuario["sitio_web"] ?? "")); ?>"
            >
        </div>

    </div>

    <div class="form-group full-width">
        <label>Biografía</label>
        <textarea 
            name="biografia" 
            rows="6"
            placeholder="Escribe algo sobre ti, tus juegos favoritos o el tipo de guías que haces..."
        ><?php echo htmlspecialchars($_POST["biografia"] ?? ($usuario["biografia"] ?? "")); ?></textarea>
    </div>

    <div class="profile-actions edit-profile-buttons">
        <button class="btn" type="submit">
            Guardar cambios
        </button>

        <a class="btn secondary-btn" href="perfil.php">
            Cancelar
        </a>
    </div>

</form>

    </section>

</main>

<?php include "includes/footer.php"; ?>