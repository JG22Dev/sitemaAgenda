<?php
// config/db.php

//variables de configuración de la base de datos CONSTANTES
define('DB_HOST', 'localhost:3307');
define('DB_USER', 'root');      
define('DB_PASS', '');          
define('DB_NAME', 'sistema_agenda');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8", DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_OBJ);
} catch (PDOException $e) {
    die("Error de conexión a la base de datos: " . $e->getMessage());
}

// CONFIGURACIÓN GLOBAL
define('NOTA_APROBACION', 7); // Si mañana cambia a 6, solo tocas aquí.
?>