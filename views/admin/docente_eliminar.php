<?php
// views/admin/docente_eliminar.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // Eliminar usuario solo si es docente (seguridad extra para no borrar admins)
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id = :id AND rol = 'docente'");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Eliminado', 'text' => 'Docente eliminado correctamente.'];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'No se encontró el docente o no tienes permisos.'];
        }
    } catch (PDOException $e) {
        $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error BD', 'text' => 'No se puede eliminar porque tiene cursos asignados.'];
    }
}

header('Location: docentes_crud.php');
exit();
?>