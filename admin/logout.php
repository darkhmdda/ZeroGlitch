<?php
require_once __DIR__ . "/../includes/seguridad.php";
csrf_verificar($_GET["csrf"] ?? null);
$_SESSION = [];

session_unset();
session_destroy();

header("Location: ../index.php");
exit;
?>