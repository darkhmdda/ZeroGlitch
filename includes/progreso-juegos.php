<?php
// Porcentaje por juego, contando las guias en las que ya marcaste algo
function zg_progreso_juegos($pdo, $idUsuario, $idJuego = 0) {
    $sql = "SELECT j.id_juego, j.nombre, SUM(p.completados) AS hechos, SUM(p.total) AS total, COUNT(*) AS guias
            FROM progreso p JOIN guias g ON g.id_guia = p.id_guia JOIN juegos j ON j.id_juego = g.id_juego
            WHERE p.id_usuario = ? AND p.total > 0" . ($idJuego ? " AND j.id_juego = ?" : "") . "
            GROUP BY j.id_juego, j.nombre ORDER BY j.nombre";
    $s = $pdo->prepare($sql);
    $s->execute($idJuego ? [$idUsuario, $idJuego] : [$idUsuario]);
    return $s->fetchAll(PDO::FETCH_ASSOC);
}

function zg_barras_progreso($filas) {
    foreach ($filas as $f) {
        $p = (int) floor($f["hechos"] * 100 / $f["total"]);
        echo '<div class="game-progress"><a href="juego.php?id=' . (int) $f["id_juego"] . '">' . htmlspecialchars($f["nombre"]) . '</a>'
            . '<progress max="100" value="' . $p . '"></progress><span>' . $p . '% · ' . (int) $f["hechos"] . ' de ' . (int) $f["total"]
            . ' en ' . (int) $f["guias"] . ' guía(s)</span></div>';
    }
}
