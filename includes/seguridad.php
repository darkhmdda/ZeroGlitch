<?php
// Proteccion CSRF y validacion de enlaces
require_once __DIR__ . "/sesion.php";
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
    session_start();
}
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(32));
}

function csrf_token() {
    return $_SESSION["csrf"];
}

function csrf_campo() {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_verificar($token) {
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(403);
        exit("Solicitud no válida o sesión expirada. Regresa, recarga la página e inténtalo de nuevo.");
    }
}

// Solo permite enlaces http y https
function enlace_valido($url) {
    return is_string($url)
        && preg_match('#^https?://#i', $url) === 1
        && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

if (($_SERVER["REQUEST_METHOD"] ?? "") === "POST") {
    csrf_verificar($_POST["csrf"] ?? null);
}
