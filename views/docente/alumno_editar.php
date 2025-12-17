<?php
// views/docente/alumno_editar.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;
$curso_id = $_GET['curso_id'] ?? null;

if (!$id || !$curso_id) { header('Location: cursos_lista.php'); exit(); }

// Buscamos el alumno directamente
$stmt = $pdo->prepare("SELECT * FROM alumnos WHERE id = :id");
$stmt->execute([':id' => $id]);
$alumno = $stmt->fetch();

if (!$alumno) { header("Location: alumnos_lista.php?curso_id=$curso_id"); exit(); }

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $dni = trim($_POST['dni']);
    $direccion = trim($_POST['direccion']);
    
    if (empty($nombre) || empty($apellido) || empty($dni)) {
        $alerta = ['icon' => 'error', 'title' => 'Faltan datos', 'text' => 'Vacío.'];
    } else {
        try {
            // Verificar DNI duplicado global (excepto este mismo alumno)
            $check = $pdo->prepare("SELECT id FROM alumnos WHERE dni = :dni AND id != :id");
            $check->execute([':dni' => $dni, ':id' => $id]);

            if ($check->rowCount() > 0) {
                 $alerta = ['icon' => 'error', 'title' => 'DNI Repetido', 'text' => 'Ese DNI ya pertenece a otra persona en el sistema.'];
            } else {
                $update = "UPDATE alumnos SET nombre=:nom, apellido=:ape, dni=:dni, direccion=:dir WHERE id=:id";
                $stmtUp = $pdo->prepare($update);
                $stmtUp->execute([':nom' => $nombre, ':ape' => $apellido, ':dni' => $dni, ':dir' => $direccion, ':id' => $id]);

                $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Actualizado', 'text' => 'Datos modificados.'];
                header("Location: alumnos_lista.php?curso_id=$curso_id");
                exit();
            }

        } catch (PDOException $e) { $alerta = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()]; }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Alumno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="container mt-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 600px;">
        <h3 class="mb-4 text-warning">✏️ Editar Alumno</h3>
        <p class="text-muted">Editando datos globales del alumno.</p>
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label>Nombre</label>
                    <input type="text" name="nombre" class="form-control" value="<?php echo htmlspecialchars($alumno->nombre); ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Apellido</label>
                    <input type="text" name="apellido" class="form-control" value="<?php echo htmlspecialchars($alumno->apellido); ?>" required>
                </div>
                <div class="col-md-6">
                    <label>DNI</label>
                    <input type="number" name="dni" class="form-control" value="<?php echo htmlspecialchars($alumno->dni); ?>" required>
                </div>
                <div class="col-md-6">
                    <label>Dirección</label>
                    <input type="text" name="direccion" class="form-control" value="<?php echo htmlspecialchars($alumno->direccion); ?>">
                </div>
                <div class="col-12 mt-4 d-flex justify-content-between">
                    <a href="alumnos_lista.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-warning">Guardar Cambios</button>
                </div>
            </div>
        </form>
    </div>
    <?php if ($alerta): ?><script>Swal.fire({icon: '<?php echo $alerta['icon']; ?>', title: '<?php echo $alerta['title']; ?>', text: '<?php echo $alerta['text']; ?>'});</script><?php endif; ?>
</body>
</html>