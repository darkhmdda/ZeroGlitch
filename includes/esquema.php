<?php
// Crea las tablas nuevas si faltan y genera avisos. No borra ningun dato.
function zg_preparar($pdo) {
    if (!$pdo->query("SHOW TABLES LIKE 'guias'")->fetchColumn()) {
        return;
    }
    if (!$pdo->query("SHOW TABLES LIKE 'guias_notificadas'")->fetchColumn()) {
        $fin = " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
        $pdo->exec("CREATE TABLE IF NOT EXISTS comentarios (id_comentario INT AUTO_INCREMENT PRIMARY KEY,
            id_guia INT NOT NULL, id_usuario INT NOT NULL, texto VARCHAR(1000) NOT NULL,
            reportado TINYINT NOT NULL DEFAULT 0, fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (id_guia))$fin");
        $pdo->exec("CREATE TABLE IF NOT EXISTS progreso (id_usuario INT NOT NULL, id_guia INT NOT NULL,
            hechos MEDIUMTEXT NOT NULL, completados INT NOT NULL DEFAULT 0, total INT NOT NULL DEFAULT 0,
            PRIMARY KEY (id_usuario, id_guia))$fin");
        $pdo->exec("CREATE TABLE IF NOT EXISTS notificaciones (id_notificacion INT AUTO_INCREMENT PRIMARY KEY,
            id_usuario INT NOT NULL, texto VARCHAR(255) NOT NULL, enlace VARCHAR(255) NOT NULL,
            leida TINYINT NOT NULL DEFAULT 0, fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY (id_usuario, leida))$fin");
        $pdo->exec("CREATE TABLE IF NOT EXISTS guias_notificadas (id_guia INT PRIMARY KEY)$fin");
        // Las guias que ya estaban publicadas no generan avisos
        $pdo->exec("INSERT IGNORE INTO guias_notificadas SELECT id_guia FROM guias WHERE estado = 'aprobada'");
        return;
    }

    $nuevas = $pdo->query("SELECT g.id_guia, g.titulo, g.id_usuario, u.usuario, u.rol FROM guias g
        LEFT JOIN usuarios u ON u.id_usuario = g.id_usuario
        LEFT JOIN guias_notificadas n ON n.id_guia = g.id_guia
        WHERE g.estado = 'aprobada' AND n.id_guia IS NULL LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($nuevas as $g) {
        $marca = $pdo->prepare("INSERT IGNORE INTO guias_notificadas (id_guia) VALUES (?)");
        $marca->execute([$g["id_guia"]]);
        if (!$marca->rowCount() || !$g["id_usuario"]) {
            continue;
        }
        $enlace = "guia.php?id=" . (int) $g["id_guia"];
        if ($g["rol"] === "usuario") {
            $pdo->prepare("INSERT INTO notificaciones (id_usuario, texto, enlace) VALUES (?, ?, ?)")
                ->execute([$g["id_usuario"], mb_substr("Tu guía \"{$g["titulo"]}\" está publicada.", 0, 255), $enlace]);
        }
        $pdo->prepare("INSERT INTO notificaciones (id_usuario, texto, enlace)
                       SELECT DISTINCT id_seguidor, ?, ? FROM seguidores WHERE id_seguido = ?")
            ->execute([mb_substr("{$g["usuario"]} publicó: {$g["titulo"]}", 0, 255), $enlace, $g["id_usuario"]]);
    }
}
