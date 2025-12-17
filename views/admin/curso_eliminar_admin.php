<?php
// views/admin/curso_eliminar_admin.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // El admin puede borrar CUALQUIER curso (no validamos docente_id)
        $stmt = $pdo->prepare("DELETE FROM cursos WHERE id = :id");
        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Eliminado', 'text' => 'El curso ha sido eliminado del sistema.'];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'Curso no encontrado.'];
        }
    } catch (PDOException $e) {
        $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error BD', 'text' => $e->getMessage()];
    }
}

header('Location: cursos_todos.php');
exit();
?>