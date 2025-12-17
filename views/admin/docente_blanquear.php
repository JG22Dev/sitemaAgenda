<?php
// views/admin/docente_blanquear.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;

if ($id) {
    try {
        // Generamos el hash de la contraseña por defecto
        $passDefault = password_hash('docente123', PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("UPDATE usuarios SET password = :pass WHERE id = :id AND rol = 'docente'");
        $stmt->execute([':pass' => $passDefault, ':id' => $id]);

        $_SESSION['alerta_temporal'] = [
            'icon' => 'success', 
            'title' => 'Contraseña Reseteada', 
            'text' => 'La nueva clave es "docente123".'
        ];

    } catch (PDOException $e) {
        $_SESSION['alerta_temporal'] = [
            'icon' => 'error', 
            'title' => 'Error', 
            'text' => $e->getMessage()
        ];
    }
}

header('Location: docentes_crud.php');
exit();
?>