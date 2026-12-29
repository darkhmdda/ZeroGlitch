<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Zero Glitch</title>
    <script>try{if(localStorage.getItem("zg-tema")==="light")document.documentElement.dataset.theme="light"}catch(e){}</script>
    <link rel="stylesheet" href="assets/css/style.css?v=17">
</head>
<body>

<header class="header">

    <a class="site-logo-link" href="index.php">
        <img 
            class="site-logo" 
            src="assets/img/logo-zero-glitch.png" 
            alt="Zero Glitch"
        >
    </a>

    <nav>
        <a href="index.php">Inicio</a>
        <a href="juegos.php">Juegos</a>
        <a href="guias.php">Guías</a>
        <a href="buscar.php">Buscar</a>
        <a href="soporte.php">Soporte</a>

        <?php if (isset($_SESSION["admin_id"]) && ($_SESSION["admin_rol"] ?? "") === "admin"): ?>

            <span class="nav-user nav-admin">
                Admin: <?php echo htmlspecialchars($_SESSION["admin_nombre"]); ?>
            </span>

            <details class="nav-dropdown">
                <summary>Administrar</summary>

                <div class="nav-dropdown-menu">
                    <a href="admin/dashboard.php">Panel admin</a>
                    <a href="admin/guias.php">Administrar guías</a>
                    <a href="admin/juegos-sugeridos.php">Juegos sugeridos</a>
                    <a href="admin/soporte.php">Mensajes de soporte</a>
                    <a href="importar-guia.php">Importar de Steam</a>
                    <a href="admin/juegos-steam.php">Juegos desde Steam</a>
                    <a href="admin/comentarios.php">Comentarios</a>
                    <a href="mis-guias.php">Mis guías</a>
                    <a href="crear-guia.php">Crear guía</a>
                    <a href="admin/restablecer.php">Restablecer contraseña</a>
                </div>
            </details>

            <a href="perfil.php">Perfil</a>
            <a href="admin/logout.php?csrf=<?php echo csrf_token(); ?>">Cerrar sesión</a>

        <?php elseif (isset($_SESSION["usuario_id"]) && ($_SESSION["usuario_rol"] ?? "") === "usuario"): ?>

            <span class="nav-user nav-normal-user">
                Hola, <?php echo htmlspecialchars($_SESSION["usuario_usuario"]); ?>
            </span>

            <a class="nav-create-guide" href="crear-guia.php">Crear guía</a>

            <details class="nav-dropdown">
                <summary>Mi cuenta</summary>
                <div class="nav-dropdown-menu">
                    <a href="perfil.php">Perfil</a>
                    <a href="mis-guias.php">Mis guías</a>
                    <a href="importar-guia.php">Importar de Steam</a>
                    <a href="logout.php?csrf=<?php echo csrf_token(); ?>">Cerrar sesión</a>
                </div>
            </details>

        <?php else: ?>

            <a href="registro.php">Registro</a>
            <a href="login.php">Login</a>

        <?php endif; ?>
        <?php if (zg_usuario() && isset($pdo)):
            $sinLeer = $pdo->prepare("SELECT COUNT(*) FROM notificaciones WHERE id_usuario = ? AND leida = 0");
            $sinLeer->execute([zg_usuario()]);
            $sinLeer = (int) $sinLeer->fetchColumn(); ?>
            <a href="notificaciones.php">Avisos<?php if ($sinLeer): ?> <b class="badge-count"><?php echo $sinLeer; ?></b><?php endif; ?></a>
        <?php endif; ?>
        <button type="button" class="tema-btn" id="temaBtn" aria-label="Cambiar entre tema claro y oscuro" title="Tema claro u oscuro">◐</button>
    </nav>
</header>