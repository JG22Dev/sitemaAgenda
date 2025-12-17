<?php
// views/docente/notas_procesar.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente' || $_SERVER['REQUEST_METHOD'] !== 'POST') { 
    header('Location: ../dashboard.php'); exit(); 
}

$curso_id = $_POST['curso_id'];
$cuatrimestre = $_POST['cuatrimestre'];
$tipo_nota = $_POST['tipo_nota'];
$notas = $_POST['nota'] ?? []; 

try {
    $pdo->beginTransaction();

    foreach ($notas as $alumno_id => $valor) {
        // Solo procesamos si no está vacío
        if ($valor !== '') {
            $valor = floatval($valor);
            
            // 🛡️ SEGURIDAD: Evitar notas imposibles (ej: 25 o -5)
            if ($valor < 0 || $valor > 10) {
                continue; // Saltamos esta nota falsa
            }

            // ✅ USAMOS LA CONSTANTE GLOBAL AQUÍ
            // Si valor >= 7 (o lo que diga la constante), es aprobado
            $aprobado = ($valor >= NOTA_APROBACION) ? 1 : 0; 

            // Verificar si ya existe para actualizar o insertar
            $sqlCheck = "SELECT id FROM notas 
                         WHERE alumno_id = :aid AND curso_id = :cid 
                         AND cuatrimestre = :cuatri AND tipo_nota = :tipo";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([
                ':aid' => $alumno_id, ':cid' => $curso_id, 
                ':cuatri' => $cuatrimestre, ':tipo' => $tipo_nota
            ]);
            $existe = $stmtCheck->fetch();

            if ($existe) {
                // UPDATE
                $sqlUpdate = "UPDATE notas SET nota = :nota, aprobado = :aprobado WHERE id = :id";
                $stmtUpdate = $pdo->prepare($sqlUpdate);
                $stmtUpdate->execute([':nota' => $valor, ':aprobado' => $aprobado, ':id' => $existe->id]);
            } else {
                // INSERT
                $sqlInsert = "INSERT INTO notas (alumno_id, curso_id, tipo_nota, nota, cuatrimestre, aprobado) 
                              VALUES (:aid, :cid, :tipo, :nota, :cuatri, :aprobado)";
                $stmtInsert = $pdo->prepare($sqlInsert);
                $stmtInsert->execute([
                    ':aid' => $alumno_id, ':cid' => $curso_id, ':tipo' => $tipo_nota,
                    ':nota' => $valor, ':cuatri' => $cuatrimestre, ':aprobado' => $aprobado
                ]);
            }
        }
    }

    $pdo->commit();
    $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Guardado', 'text' => 'Notas actualizadas correctamente.'];

} catch (PDOException $e) {
    $pdo->rollBack();
    $_SESSION['alerta_temporal'] = ['icon' => 'error', 'title' => 'Error', 'text' => 'Error al guardar: ' . $e->getMessage()];
}

header("Location: notas_planilla.php?curso_id=$curso_id&cuatrimestre=$cuatrimestre&tipo_nota=$tipo_nota");
exit();
?>