<?php
// views/docente/alumno_eliminar.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$alumno_id = $_GET['id'] ?? null;
$curso_id = $_GET['curso_id'] ?? null;

if ($alumno_id && $curso_id) {
    try {
        // Validar que el curso pertenece al docente (seguridad)
        $check = $pdo->prepare("SELECT id FROM cursos WHERE id = :cid AND docente_id = :uid");
        $check->execute([':cid' => $curso_id, ':uid' => $usuario_id]);
        
        if ($check->rowCount() > 0) {
            // BORRAMOS SOLO LA INSCRIPCIÓN (Desvincular del curso)
            $stmt = $pdo->prepare("DELETE FROM inscripciones WHERE alumno_id = :aid AND curso_id = :cid");
            $stmt->execute([':aid' => $alumno_id, ':cid' => $curso_id]);

            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Quitado', 'text' => 'El alumno fue removido de la lista del curso.'];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'No tienes permiso sobre este curso.'];
        }

    } catch (PDOException $e) {
        $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error BD', 'text' => $e->getMessage()];
    }
}

header("Location: alumnos_lista.php?curso_id=" . $curso_id);
exit();
?>