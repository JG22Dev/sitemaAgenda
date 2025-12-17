<?php
// views/auth_check.php
// Importante: Asume que está en views/ y necesita retroceder a config/

session_start();

if (!isset($_SESSION['usuario_id'])) {
    // Si no hay sesión, redirigir al login
    header('Location: ../login.php');
    exit();
}

// Variables globales para usar en las vistas
$usuario_id = $_SESSION['usuario_id'];
$usuario_rol = $_SESSION['usuario_rol'];
$usuario_email = $_SESSION['usuario_email'];

// Incluir la conexión a la base de datos
require_once __DIR__ . '/../config/db.php';
?>