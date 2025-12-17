<?php
// views/admin/cursos_todos.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

// CONSULTA ACTUALIZADA:
// Cuenta alumnos reales desde la tabla 'inscripciones' usando una subconsulta
$sql = "SELECT c.*, u.nombre as doc_nombre, u.apellido as doc_apellido,
        (SELECT COUNT(*) FROM inscripciones WHERE curso_id = c.id) as total_alumnos
        FROM cursos c 
        INNER JOIN usuarios u ON c.docente_id = u.id 
        ORDER BY c.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute();
$cursos = $stmt->fetchAll();

// INCLUIR HEADER
include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="text-primary">🌎 Monitor Global de Cursos</h2>
        <p class="text-muted">Listado de todos los cursos y alumnos del instituto</p>
    </div>
    <a href="docentes_crud.php" class="btn btn-outline-secondary">⬅ Volver a Docentes</a>
</div>

<?php if (empty($cursos)): ?>
    <div class="alert alert-info">No hay cursos registrados en el sistema.</div>
<?php else: ?>
    <div class="table-responsive shadow-sm">
        <table class="table table-hover table-bordered">
            <thead class="table-dark">
                <tr>
                    <th>Curso</th>
                    <th>Materia</th>
                    <th>Docente a Cargo</th>
                    <th>Alumnos</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cursos as $c): ?>
                <tr>
                    <td><?php echo htmlspecialchars($c->anio_curso); ?></td>
                    <td><?php echo htmlspecialchars($c->materia); ?></td>
                    <td class="text-primary fw-bold">
                        <?php echo htmlspecialchars($c->doc_apellido . " " . $c->doc_nombre); ?>
                    </td>
                    <td>
                        <span class="badge bg-info text-dark">
                            <?php echo $c->total_alumnos; ?> registrados
                        </span>
                    </td>
                    <td>
                        <a href="alumnos_curso_admin.php?curso_id=<?php echo $c->id; ?>" class="btn btn-sm btn-info text-white" title="Ver Lista de Alumnos">
                            👥 Ver Alumnos
                        </a>

                        <button onclick="borrarCurso(<?php echo $c->id; ?>)" class="btn btn-sm btn-danger" title="Eliminar Curso">🗑️</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<script>
    function borrarCurso(id) {
        Swal.fire({
            title: '¿Eliminar Curso?',
            text: "Se borrará el curso, sus alumnos y notas.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, borrar'
        }).then((r) => {
            if(r.isConfirmed) window.location.href = 'curso_eliminar_admin.php?id='+id;
        })
    }
</script>

<?php include '../../includes/footer.php'; ?>