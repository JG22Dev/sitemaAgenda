<?php
// views/docente/procesar_curso.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? null;

if ($action === 'delete' && $id) {
    try {
        // SEGURIDAD CRÍTICA: "AND docente_id = :uid"
        // Esto asegura que un docente no pueda borrar el curso de otro.
        $stmt = $pdo->prepare("DELETE FROM cursos WHERE id = :id AND docente_id = :uid");
        $stmt->execute([':id' => $id, ':uid' => $usuario_id]);

        if ($stmt->rowCount() > 0) {
            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Eliminado', 'text' => 'El curso se eliminó correctamente.'];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'No se pudo eliminar el curso (quizás no te pertenece).'];
        }
    } catch (PDOException $e) {
        $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error BD', 'text' => $e->getMessage()];
    }
}

header('Location: cursos_lista.php');
exit();
?>