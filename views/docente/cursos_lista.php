<?php
// views/docente/cursos_lista.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

try {
    // Consulta optimizada: Trae TODO de cursos (c.*) y cuenta los alumnos inscritos
    $sql = "SELECT c.*, 
            (SELECT COUNT(*) FROM inscripciones i WHERE i.curso_id = c.id) as total_alumnos 
            FROM cursos c WHERE c.docente_id = :id ORDER BY c.anio_curso ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $usuario_id]);
    $cursos = $stmt->fetchAll();
} catch (PDOException $e) { $cursos = []; }

include '../../includes/header.php';
?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">📚 Mis Cursos</h2>
        <div>
            <a href="calendario.php" class="btn btn-warning text-dark fw-bold me-2">📅 Ver Calendario</a>
            <button onclick="window.print()" class="btn btn-secondary me-2 no-print">🖨️ Imprimir Lista</button>
            <a href="curso_crear.php" class="btn btn-success">➕ Nuevo Curso</a>
            
        </div>
    </div>

    <?php if (empty($cursos)): ?>
        <div class="alert alert-info text-center">Aún no tienes cursos.</div>
    <?php else: ?>
        <div class="table-responsive shadow-sm">
            <table class="table table-hover table-bordered">
                <thead class="table-primary">
                    <tr>
                        <th>Año/Grado</th>
                        <th>Materia</th>
                        <th>Escuela</th>
                        <th>Alumnos</th>
                        <th class="no-print">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cursos as $c): ?>
                    <?php 
                        // PROTECCIÓN CONTRA EL ERROR:
                        // Si 'cant_alumnos' no viene de la BD, usamos 30 por defecto.
                        $limite = $c->cant_alumnos ?? 30; 
                    ?>
                    <tr>
                        <td class="fw-bold"><?php echo htmlspecialchars($c->anio_curso); ?></td>
                        <td><?php echo htmlspecialchars($c->materia); ?></td>
                        <td><?php echo htmlspecialchars($c->escuela); ?></td>
                        <td class="fw-bold <?php echo ($c->total_alumnos >= $limite) ? 'text-danger' : 'text-success'; ?>">
                            <?php echo $c->total_alumnos; ?> / <?php echo $limite; ?>
                        </td>
                        <td class="no-print">
                            <a href="alumnos_lista.php?curso_id=<?php echo $c->id; ?>" class="btn btn-sm btn-info text-white me-1">🎓 Alumnos</a>
                            <a href="curso_editar.php?id=<?php echo $c->id; ?>" class="btn btn-sm btn-warning me-1">✏️</a>
                            <button onclick="confirmarEliminar(<?php echo $c->id; ?>)" class="btn btn-sm btn-danger">🗑️</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <script>
        function confirmarEliminar(id) {
            Swal.fire({
                title: '¿Eliminar?', text: "Se borrará todo el curso.", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Sí, borrar'
            }).then((r) => { if(r.isConfirmed) window.location.href = 'procesar_curso.php?action=delete&id=' + id; })
        }
    </script>

<?php include '../../includes/footer.php'; ?>