<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
include "includes/header.php";

$juegos = $pdo->query("SELECT * FROM juegos ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="container">

    <section class="section">
        <h2>Juegos disponibles</h2>
        <p class="section-text">
            Selecciona un juego para consultar sus guías, logros, mapas, habilidades y estrategias.
        </p>

        <div class="cards">
            <?php foreach ($juegos as $juego): ?>
                <div class="card">

                    <?php
                        $rutaImagen = "assets/img/juegos/" . $juego["imagen"];
                    ?>

                    <?php if (!empty($juego["imagen"]) && file_exists($rutaImagen)): ?>
                        <img 
                            class="game-cover" 
                            src="<?php echo htmlspecialchars($rutaImagen); ?>" 
                            alt="<?php echo htmlspecialchars($juego["nombre"]); ?>"
                        >
                    <?php else: ?>
                        <div class="game-cover placeholder-img">
                            Sin imagen
                        </div>
                    <?php endif; ?>

                    <h3>
                        <a class="game-title-link" href="juego.php?id=<?php echo $juego['id_juego']; ?>">
                            <?php echo htmlspecialchars($juego['nombre']); ?>
                        </a>
                    </h3>

                    <p><strong>Plataforma:</strong> <?php echo htmlspecialchars($juego['plataforma']); ?></p>
                    <p><strong>Género:</strong> <?php echo htmlspecialchars($juego['genero']); ?></p>
                    <p><?php echo htmlspecialchars($juego['descripcion']); ?></p>

                    <a class="btn" href="juego.php?id=<?php echo $juego['id_juego']; ?>">
                        Ver guías
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<?php include "includes/footer.php"; ?>