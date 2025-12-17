<?php
// views/admin/docente_crear.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $dni = trim($_POST['dni']);
    $email = trim($_POST['email']);
    $password = $_POST['password']; // TEXTO PLANO
    $direccion = trim($_POST['direccion']);

    // Validar duplicado de email
    $check = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email");
    $check->execute([':email' => $email]);

    if ($check->rowCount() > 0) {
        $alerta = ['icon' => 'warning', 'title' => 'Email repetido', 'text' => 'Ese correo ya está registrado.'];
    } else {
        try {
            $sql = "INSERT INTO usuarios (nombre, apellido, dni, email, password, direccion, rol) 
                    VALUES (:nom, :ape, :dni, :email, :pass, :dir, 'docente')";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nom' => $nombre, ':ape' => $apellido, ':dni' => $dni,
                ':email' => $email, ':pass' => $password, ':dir' => $direccion
            ]);

            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Creado', 'text' => 'Docente registrado exitosamente.'];
            header('Location: docentes_crud.php');
            exit();
        } catch (PDOException $e) {
            $alerta = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="container mt-5">
    <div class="card p-4 mx-auto shadow" style="max-width: 600px;">
        <h3 class="mb-4 text-primary">Registrar Nuevo Docente</h3>
        <form method="POST">
            <div class="row g-3">
                <div class="col-6"><label>Nombre</label><input type="text" name="nombre" class="form-control" required></div>
                <div class="col-6"><label>Apellido</label><input type="text" name="apellido" class="form-control" required></div>
                <div class="col-6"><label>DNI</label><input type="text" name="dni" class="form-control" required></div>
                <div class="col-6"><label>Email</label><input type="email" name="email" class="form-control" required></div>
                <div class="col-12"><label>Dirección</label><input type="text" name="direccion" class="form-control" required></div>
                <div class="col-12">
                    <label>Contraseña (Texto Plano)</label>
                    <input type="text" name="password" class="form-control" required>
                </div>
                
                <div class="col-12 mt-4 d-flex justify-content-between">
                    <a href="docentes_crud.php" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </div>
        </form>
    </div>
    <?php if ($alerta): ?>
    <script>Swal.fire({icon: '<?php echo $alerta['icon']; ?>', title: '<?php echo $alerta['title']; ?>', text: '<?php echo $alerta['text']; ?>'});</script>
    <?php endif; ?>
</body>
</html>