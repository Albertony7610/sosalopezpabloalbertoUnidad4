<?php
require_once __DIR__ . '/database.php';
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'),
    'samesite' => 'Lax'
]);
if (session_status() === PHP_SESSION_NONE) session_start();

function generarToken(): string {
    if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf_token'];
}
function verificarToken($token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}
function verificarSesion(): void {
    if (empty($_SESSION['usuario'])) { header('Location: login.php'); exit; }
}
function limpiar($texto): string {
    return htmlspecialchars((string)$texto, ENT_QUOTES, 'UTF-8');
}
