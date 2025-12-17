<?php
// views/admin/docentes_crud.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE rol = 'docente' ORDER BY apellido ASC");
$stmt->execute();
$docentes = $stmt->fetchAll();

// 1. INCLUIR HEADER
include '../../includes/header.php';
?>

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">👨‍🏫 Gestión de Docentes</h2>
        <div>
            <a href="docente_crear.php" class="btn btn-success">➕ Nuevo Docente</a>
        </div>
    </div>

    <?php if (empty($docentes)): ?>
        <div class="alert alert-info">No hay docentes registrados.</div>
    <?php else: ?>
        <div class="table-responsive shadow-sm">
            <table class="table table-hover table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Apellido y Nombre</th>
                        <th>DNI</th>
                        <th>Email</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($docentes as $d): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($d->apellido . " " . $d->nombre); ?></td>
                        <td><?php echo htmlspecialchars($d->dni); ?></td>
                        <td><?php echo htmlspecialchars($d->email); ?></td>
                        <td>
                            <a href="docente_editar.php?id=<?php echo $d->id; ?>" class="btn btn-sm btn-warning">✏️</a>
                            <button onclick="confirmarEliminar(<?php echo $d->id; ?>)" class="btn btn-sm btn-danger">🗑️</button>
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
                title: '¿Eliminar?', text: "Se borrará al docente y sus cursos.", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Sí, borrar'
            }).then((r) => { if (r.isConfirmed) window.location.href = 'docente_eliminar.php?id=' + id; })
        }
    </script>

<?php 
// 2. INCLUIR FOOTER
include '../../includes/footer.php'; 
?>