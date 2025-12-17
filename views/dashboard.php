<?php
// views/dashboard.php
require_once 'auth_check.php';

// Redirección según rol
if ($usuario_rol === 'docente') {
    header('Location: docente/cursos_lista.php');
    exit();
} elseif ($usuario_rol === 'admin') {
    // AHORA SÍ: Redirige al CRUD de docentes
    header('Location: admin/docentes_crud.php');
    exit();
} else {
    // Rol desconocido
    echo "Error: Rol no identificado.";
    echo "<br><a href='../logout.php'>Salir</a>";
}
?>