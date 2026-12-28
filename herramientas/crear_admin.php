<?php
if (PHP_SAPI !== "cli") {
    exit;
}
require __DIR__ . "/../config/db.php";

function preguntar($texto) {
    echo $texto;
    return trim((string) fgets(STDIN));
}

$usuario = preguntar("Usuario administrador: ");
$password = preguntar("Contrasena nueva (min. 8, se vera al escribir): ");

if (strlen($usuario) < 3 || strlen($password) < 8) {
    exit("Usuario o contrasena demasiado cortos.\n");
}

$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE usuario = ?");
$stmt->execute([$usuario]);

if ($id = $stmt->fetchColumn()) {
    if (strtolower(preguntar("La cuenta ya existe. Cambiar su contrasena y hacerla admin? (s/n): ")) !== "s") {
        exit("Sin cambios.\n");
    }
    $pdo->prepare("UPDATE usuarios SET password = ?, rol = 'admin', estado = 'activo' WHERE id_usuario = ?")
        ->execute([$hash, $id]);
} else {
    $pdo->prepare("INSERT INTO usuarios (nombre, usuario, password, rol, estado) VALUES (?, ?, ?, 'admin', 'activo')")
        ->execute([$usuario, $usuario, $hash]);
}
echo "Listo.\n";
