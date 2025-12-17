<?php
// views/admin/alumno_eliminar_global.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // DELETE SIMPLE
        // Como configuramos la BD con CASCADE, esto borra:
        // 1. El Alumno
        // 2. Sus inscripciones
        // 3. Sus notas
        $stmt = $pdo->prepare("DELETE FROM alumnos WHERE id = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Eliminado', 'text' => 'El alumno ha sido borrado del sistema definitivamente.'];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'No se encontró el alumno.'];
        }

    } catch (PDOException $e) {
        $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error BD', 'text' => $e->getMessage()];
    }
}

header('Location: alumnos_globales.php');
exit();
?>