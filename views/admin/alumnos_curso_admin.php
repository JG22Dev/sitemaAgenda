<?php
// views/admin/alumnos_curso_admin.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$curso_id = $_GET['curso_id'] ?? null;
if (!$curso_id) { header('Location: cursos_todos.php'); exit(); }

// 1. Obtener info del curso
$sql = "SELECT c.*, u.nombre as doc_nombre, u.apellido as doc_apellido 
        FROM cursos c 
        INNER JOIN usuarios u ON c.docente_id = u.id 
        WHERE c.id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $curso_id]);
$curso = $stmt->fetch();

if (!$curso) { header('Location: cursos_todos.php'); exit(); }

// 2. OBTENER ALUMNOS (CONSULTA CORREGIDA CON JOIN)
// Buscamos en 'alumnos' aquellos que tengan una 'inscripcion' con este curso_id
$sqlAlumnos = "SELECT a.* FROM alumnos a 
               INNER JOIN inscripciones i ON a.id = i.alumno_id 
               WHERE i.curso_id = :cid 
               ORDER BY a.apellido ASC";
$stmtAl = $pdo->prepare($sqlAlumnos);
$stmtAl->execute([':cid' => $curso_id]);
$alumnos = $stmtAl->fetchAll();

include '../../includes/header.php';
?>

<div class="card mb-4">
    <div class="card-header bg-primary text-white">
        <h4 class="mb-0">Alumnos: <?php echo htmlspecialchars($curso->anio_curso . " - " . $curso->materia); ?></h4>
    </div>
    <div class="card-body">
        <p class="mb-1"><strong>Docente:</strong> <?php echo htmlspecialchars($curso->doc_apellido . " " . $curso->doc_nombre); ?></p>
        <p class="mb-0"><strong>Escuela:</strong> <?php echo htmlspecialchars($curso->escuela); ?></p>
    </div>
</div>

<div class="d-flex justify-content-end mb-3">
    <a href="cursos_todos.php" class="btn btn-outline-secondary">⬅ Volver a Lista de Cursos</a>
</div>

<?php if (empty($alumnos)): ?>
    <div class="alert alert-warning">Este curso no tiene alumnos cargados.</div>
<?php else: ?>
    <table class="table table-striped table-bordered">
        <thead class="table-dark">
            <tr>
                <th>Apellido</th>
                <th>Nombre</th>
                <th>DNI</th>
                <th>Dirección</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($alumnos as $al): ?>
            <tr>
                <td><?php echo htmlspecialchars($al->apellido); ?></td>
                <td><?php echo htmlspecialchars($al->nombre); ?></td>
                <td><?php echo htmlspecialchars($al->dni); ?></td>
                <td><?php echo htmlspecialchars($al->direccion); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php include '../../includes/footer.php'; ?>