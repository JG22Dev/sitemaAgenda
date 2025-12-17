<?php
// views/docente/procesar_condicion.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente' || $_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ../dashboard.php'); exit(); 
}

$curso_id = $_POST['curso_id'];
$condiciones = $_POST['condicion'] ?? []; // Array [id_alumno => 'Aprobado']

try {
    $pdo->beginTransaction();

    $sql = "UPDATE alumnos SET condicion = :cond WHERE id = :id AND curso_id = :cid";
    $stmt = $pdo->prepare($sql);

    foreach ($condiciones as $alumno_id => $estado) {
        $stmt->execute([
            ':cond' => $estado,
            ':id' => $alumno_id,
            ':cid' => $curso_id
        ]);
    }

    $pdo->commit();
    $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Actualizado', 'text' => 'Las condiciones de los alumnos se han guardado.'];

} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'Error al guardar: ' . $e->getMessage()];
}

header("Location: notas_vista.php?curso_id=" . $curso_id);
exit();
?>