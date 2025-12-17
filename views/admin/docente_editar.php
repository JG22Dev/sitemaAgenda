<?php
// views/admin/docente_editar.php
require_once '../auth_check.php';
require_once '../../config/db.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: docentes_crud.php'); exit(); }

// Buscar datos actuales
$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = :id AND rol = 'docente'");
$stmt->execute([':id' => $id]);
$docente = $stmt->fetch();

if (!$docente) { header('Location: docentes_crud.php'); exit(); }

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $dni = trim($_POST['dni']);
    $email = trim($_POST['email']);
    $direccion = trim($_POST['direccion']);
    $password = trim($_POST['password']); // Aquí recibimos la nueva contraseña (o la vieja)

    try {
        $sql = "UPDATE usuarios SET nombre=:nom, apellido=:ape, dni=:dni, email=:email, direccion=:dir, password=:pass WHERE id=:id";
        $stmtUp = $pdo->prepare($sql);
        $stmtUp->execute([
            ':nom' => $nombre, ':ape' => $apellido, ':dni' => $dni,
            ':email' => $email, ':dir' => $direccion, ':pass' => $password, ':id' => $id
        ]);

        $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Actualizado', 'text' => 'Datos y contraseña actualizados.'];
        header('Location: docentes_crud.php');
        exit();

    } catch (PDOException $e) {
        $alerta = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 600px;">
        <h3 class="mb-3 text-warning">Editar Docente</h3>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6"><label>Nombre</label><input type="text" name="nombre" class="form-control" value="<?php echo htmlspecialchars($docente->nombre); ?>" required></div>
                <div class="col-md-6"><label>Apellido</label><input type="text" name="apellido" class="form-control" value="<?php echo htmlspecialchars($docente->apellido); ?>" required></div>
                <div class="col-md-6"><label>DNI</label><input type="text" name="dni" class="form-control" value="<?php echo htmlspecialchars($docente->dni); ?>" required></div>
                <div class="col-md-6"><label>Email</label><input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($docente->email); ?>" required></div>
                <div class="col-12"><label>Dirección</label><input type="text" name="direccion" class="form-control" value="<?php echo htmlspecialchars($docente->direccion); ?>"></div>
                
                <div class="col-12 bg-warning bg-opacity-10 p-3 rounded border border-warning">
                    <label class="fw-bold text-dark">🔐 Contraseña (Blanqueo / Cambio)</label>
                    <input type="text" name="password" class="form-control" value="<?php echo htmlspecialchars($docente->password); ?>" required>
                    <small class="text-muted">Borra y escribe una nueva para cambiarla.</small>
                </div>

                <div class="col-12 d-flex justify-content-between mt-4">
                    <a href="docentes_crud.php" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>