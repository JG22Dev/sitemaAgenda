<?php
// views/admin/alumnos_globales.php
require_once '../auth_check.php';

if ($usuario_rol !== 'admin') { header('Location: ../dashboard.php'); exit(); }

$busqueda = trim($_GET['q'] ?? '');

// CONSULTA GLOBAL
// Traemos al alumno y usamos GROUP_CONCAT para mostrar en una sola celda
// todas las materias en las que está inscripto (separadas por coma).
$sql = "SELECT a.*, 
        GROUP_CONCAT(CONCAT(c.materia, ' (', c.anio_curso, ')') SEPARATOR '<br>') as materias_inscriptas
        FROM alumnos a
        LEFT JOIN inscripciones i ON a.id = i.alumno_id
        LEFT JOIN cursos c ON i.curso_id = c.id";

$params = [];

if (!empty($busqueda)) {
    $sql .= " WHERE a.apellido LIKE :b OR a.nombre LIKE :b OR a.dni LIKE :b";
    $params[':b'] = "%$busqueda%";
}

$sql .= " GROUP BY a.id ORDER BY a.apellido ASC LIMIT 100"; // Límite para no saturar si hay miles

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$alumnos = $stmt->fetchAll();

include '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="text-primary">👥 Padrón General de Alumnos</h2>
        <p class="text-muted">Gestión global de alumnos de la institución</p>
    </div>
    <a href="../dashboard.php" class="btn btn-outline-secondary">⬅ Volver al Panel</a>
</div>

<div class="card bg-light mb-4 p-3 shadow-sm">
    <form method="GET" class="row g-2">
        <div class="col-md-10">
            <input type="text" name="q" class="form-control" placeholder="Buscar por Apellido, Nombre o DNI..." value="<?php echo htmlspecialchars($busqueda); ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">🔍 Buscar</button>
        </div>
    </form>
</div>

<?php if (empty($alumnos)): ?>
    <div class="alert alert-info text-center">No se encontraron alumnos registrados.</div>
<?php else: ?>
    <div class="table-responsive shadow-sm">
        <table class="table table-hover table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Apellido y Nombre</th>
                    <th>DNI</th>
                    <th>Dirección</th>
                    <th>Cursando Actualmente</th>
                    <th class="text-center">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alumnos as $al): ?>
                <tr>
                    <td class="fw-bold text-uppercase"><?php echo htmlspecialchars($al->apellido . ", " . $al->nombre); ?></td>
                    <td><?php echo htmlspecialchars($al->dni); ?></td>
                    <td><?php echo htmlspecialchars($al->direccion); ?></td>
                    <td>
                        <?php 
                            if ($al->materias_inscriptas) {
                                echo "<small class='text-muted'>" . $al->materias_inscriptas . "</small>";
                            } else {
                                echo "<span class='badge bg-secondary'>Sin inscripciones</span>";
                            }
                        ?>
                    </td>
                    <td class="text-center">
                        <button onclick="borrarGlobal(<?php echo $al->id; ?>)" class="btn btn-danger btn-sm" title="Eliminar Alumno del Sistema">
                            🗑️ Eliminar
                        </button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <small class="text-muted">* Se muestran los primeros 100 resultados. Usa el buscador para encontrar específicos.</small>
<?php endif; ?>

<script>
    function borrarGlobal(id) {
        Swal.fire({
            title: '¿ELIMINAR ALUMNO?',
            text: "⚠️ ¡Cuidado! Esto borrará al alumno permanentemente, junto con todas sus notas e inscripciones en TODOS los cursos. No se puede deshacer.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Sí, eliminar definitivamente'
        }).then((r) => {
            if(r.isConfirmed) window.location.href = 'alumno_eliminar_global.php?id=' + id;
        })
    }
</script>

<?php include '../../includes/footer.php'; ?>