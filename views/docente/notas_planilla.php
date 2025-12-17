<?php
// views/docente/notas_planilla.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$curso_id = $_GET['curso_id'] ?? null;
if (!$curso_id) { header('Location: cursos_lista.php'); exit(); }

// 1. Obtener Datos del Curso
$stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = :id AND docente_id = :uid");
$stmt->execute([':id' => $curso_id, ':uid' => $usuario_id]);
$curso = $stmt->fetch();

if (!$curso) { die("Curso no encontrado o acceso denegado."); }

// ---------------------------------------------------------
// MODELO DE EVALUACIÓN PERSONALIZADO
// ---------------------------------------------------------
$instancias = [
    'Parcial 1', 
    'Recuperatorio 1',
    'Parcial 2', 
    'Recuperatorio 2',
    'TP 1', 
    'TP 2', 
    'TP 3',
    'Nota Conceptual',
    'Nota Final'
];

$instancia_selecc = $_GET['instancia'] ?? 'Parcial 1';
$mensaje = null;

// 3. PROCESAR GUARDADO DE NOTAS
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $notas_input = $_POST['nota'] ?? []; 
    $instancia_form = $_POST['instancia_actual'];

    try {
        $pdo->beginTransaction();

        foreach ($notas_input as $inscripcion_id => $valor) {
            // Permitimos guardar vacío para borrar nota si se borra el número
            if ($valor === '') $valor = null; 

            // Verificamos si ya existe nota
            $sqlCheck = "SELECT id FROM notas WHERE inscripcion_id = :inscr AND instancia = :inst";
            $stmtCheck = $pdo->prepare($sqlCheck);
            $stmtCheck->execute([':inscr' => $inscripcion_id, ':inst' => $instancia_form]);
            $existe = $stmtCheck->fetch();

            if ($existe) {
                if ($valor === null) {
                    // Si borraron el número, borramos el registro
                    $pdo->prepare("DELETE FROM notas WHERE id = :id")->execute([':id' => $existe->id]);
                } else {
                    // Update
                    $pdo->prepare("UPDATE notas SET nota = :val WHERE id = :id")->execute([':val' => $valor, ':id' => $existe->id]);
                }
            } else {
                if ($valor !== null) {
                    // Insert
                    $pdo->prepare("INSERT INTO notas (inscripcion_id, nota, instancia) VALUES (:inscr, :val, :inst)")
                        ->execute([':inscr' => $inscripcion_id, ':val' => $valor, ':inst' => $instancia_form]);
                }
            }
        }

        $pdo->commit();
        $mensaje = "✅ Notas de '$instancia_form' guardadas correctamente.";

    } catch (PDOException $e) {
        $pdo->rollBack();
        $mensaje = "❌ Error al guardar: " . $e->getMessage();
    }
}

// 4. Obtener Alumnos + Notas
$sqlAlumnos = "SELECT a.apellido, a.nombre, i.id as inscripcion_id, n.nota 
               FROM inscripciones i
               INNER JOIN alumnos a ON i.alumno_id = a.id
               LEFT JOIN notas n ON n.inscripcion_id = i.id AND n.instancia = :inst
               WHERE i.curso_id = :cid
               ORDER BY a.apellido ASC";
$stmtAl = $pdo->prepare($sqlAlumnos);
$stmtAl->execute([':cid' => $curso_id, ':inst' => $instancia_selecc]);
$alumnos = $stmtAl->fetchAll();

require_once '../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="text-primary mb-0">📝 Cargar Calificaciones</h3>
        <p class="text-muted mb-0"><?php echo htmlspecialchars($curso->materia . " - " . $curso->anio_curso); ?></p>
    </div>
    <a href="alumnos_lista.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-secondary">⬅ Volver</a>
</div>

<?php if ($mensaje): ?>
    <div class="alert alert-info alert-dismissible fade show">
        <?php echo $mensaje; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card p-4 shadow-sm">
    <form method="GET" class="mb-4 row align-items-center bg-light p-3 rounded">
        <input type="hidden" name="curso_id" value="<?php echo $curso_id; ?>">
        <label class="col-auto fw-bold">Seleccionar Instancia:</label>
        <div class="col-auto">
            <select name="instancia" class="form-select" onchange="this.form.submit()">
                <?php foreach ($instancias as $inst): ?>
                    <option value="<?php echo $inst; ?>" <?php echo ($inst == $instancia_selecc) ? 'selected' : ''; ?>>
                        <?php echo $inst; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    </form>

    <form method="POST">
        <input type="hidden" name="instancia_actual" value="<?php echo htmlspecialchars($instancia_selecc); ?>">
        
        <div class="table-responsive">
            <table class="table table-hover align-middle border">
                <thead class="table-dark">
                    <tr>
                        <th>Alumno</th>
                        <th style="width: 150px;">Nota (<?php echo $instancia_selecc; ?>)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($alumnos)): ?>
                        <tr><td colspan="2" class="text-center py-3">No hay alumnos inscriptos.</td></tr>
                    <?php else: ?>
                        <?php foreach ($alumnos as $al): ?>
                        <tr>
                            <td class="fw-bold text-uppercase">
                                <?php echo htmlspecialchars($al->apellido . ", " . $al->nombre); ?>
                            </td>
                            <td>
                                <input type="number" 
                                       name="nota[<?php echo $al->inscripcion_id; ?>]" 
                                       class="form-control text-center fw-bold" 
                                       step="0.01" min="1" max="10" 
                                       placeholder="-"
                                       value="<?php echo $al->nota; ?>">
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="text-end mt-3">
            <button type="submit" class="btn btn-success px-5 fw-bold shadow">💾 Guardar Notas</button>
        </div>
    </form>
</div>

<?php include '../../includes/footer.php'; ?>