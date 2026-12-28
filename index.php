<?php
require_once __DIR__ . "/includes/seguridad.php";
require_once "config/db.php";
include "includes/header.php";

$categorias = $pdo->query("SELECT * FROM categorias ORDER BY nombre ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="container">

    <section class="hero">
        <h2>Encuentra la guía exacta sin perder tiempo</h2>
        <p>
            Consulta objetos clave, jefes, mapas, misiones y estrategias de videojuegos
            de forma rápida, clara y organizada.
        </p>

        <form action="buscar.php" method="GET" class="search-box">
            <input 
                type="text" 
                name="q" 
                placeholder="Buscar objeto, jefe, misión o juego..."
            >
            <button type="submit">Buscar</button>
        </form>
    </section>

    <section class="section">
        <h2>Categorías</h2>

        <div class="cards">
            <?php foreach ($categorias as $categoria): ?>
                <a class="card category-card-link" href="guias.php?categoria=<?php echo $categoria['id_categoria']; ?>">
                    <h3><?php echo htmlspecialchars($categoria['nombre']); ?></h3>
                    <p><?php echo htmlspecialchars($categoria['descripcion']); ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

</main>

<?php include "includes/footer.php"; ?>