<?php
// views/docente/curso_editar.php
require_once '../auth_check.php';
require_once '../../includes/header.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$id = $_GET['id'] ?? null;
if (!$id) { header('Location: cursos_lista.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = :id AND docente_id = :uid");
$stmt->execute([':id' => $id, ':uid' => $usuario_id]);
$curso = $stmt->fetch();

if (!$curso) { header('Location: cursos_lista.php'); exit(); }

// Traer horarios actuales para mostrar en el form
$stmtH = $pdo->prepare("SELECT * FROM cursos_horarios WHERE curso_id = :cid");
$stmtH->execute([':cid' => $id]);
$horarios_existentes = $stmtH->fetchAll();

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $materia = $_POST['materia'];
    $anio = $_POST['anio_curso'];
    $escuela = $_POST['escuela'];
    $cant = $_POST['cant_alumnos'];
    $dir = $_POST['direccion_escuela'];
    
    $dias = $_POST['dia'] ?? [];
    $inicios = $_POST['inicio'] ?? [];
    $fines = $_POST['fin'] ?? [];

    try {
        $pdo->beginTransaction();

        // A. Actualizar datos básicos
        $sqlUp = "UPDATE cursos SET materia=:mat, anio_curso=:anio, escuela=:esc, cant_alumnos=:cant, direccion_escuela=:dir 
                  WHERE id=:id AND docente_id=:uid";
        $stmtUp = $pdo->prepare($sqlUp);
        $stmtUp->execute([
            ':mat' => $materia, ':anio' => $anio, ':esc' => $escuela, 
            ':cant' => $cant, ':dir' => $dir, ':id' => $id, ':uid' => $usuario_id
        ]);

        // B. Actualizar Horarios (Borrar viejos -> Insertar nuevos)
        // PERO PRIMERO: Detectar superposiciones
        $pdo->prepare("DELETE FROM cursos_horarios WHERE curso_id = ?")->execute([$id]);

        $hubo_superposicion = false;
        $detalles_superposicion = "";

        for ($i = 0; $i < count($dias); $i++) {
            $dia = $dias[$i];
            $ini = $inicios[$i];
            $fin = $fines[$i];

            if (!empty($dia) && !empty($ini) && !empty($fin)) {
                if ($ini >= $fin) continue;

                // 🛑 DETECTOR INTELIGENTE (Excluyendo este mismo curso)
                // Buscamos conflictos en OTROS cursos (id != :id_actual)
                $sqlCheck = "SELECT c.materia, h.hora_inicio, h.hora_fin 
                             FROM cursos_horarios h
                             INNER JOIN cursos c ON h.curso_id = c.id
                             WHERE c.docente_id = :uid 
                             AND c.id != :id_actual 
                             AND h.dia_semana = :dia 
                             AND (:inicio < h.hora_fin AND :fin > h.hora_inicio)";
                
                $stmtCheck = $pdo->prepare($sqlCheck);
                $stmtCheck->execute([
                    ':uid' => $usuario_id, 
                    ':id_actual' => $id, // <-- CLAVE PARA NO CHOCAR CON UNO MISMO
                    ':dia' => $dia, 
                    ':inicio' => $ini, 
                    ':fin' => $fin
                ]);

                if ($stmtCheck->rowCount() > 0) {
                    $hubo_superposicion = true;
                    $choque = $stmtCheck->fetch();
                    $detalles_superposicion .= "<br>• $dia: Choque con " . htmlspecialchars($choque->materia);
                }

                $pdo->prepare("INSERT INTO cursos_horarios (curso_id, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)")
                    ->execute([$id, $dia, $ini, $fin]);
            }
        }

        $pdo->commit();

        if ($hubo_superposicion) {
            $_SESSION['alerta_temporal'] = ['icon' => 'warning', 'title' => 'Guardado con Alertas', 'text' => 'Horarios actualizados, pero hay superposiciones:' . $detalles_superposicion];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Actualizado', 'text' => 'Curso modificado correctamente.'];
        }

        header('Location: cursos_lista.php');
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack();
        $alerta = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()];
    }
}
?>

<div class="card p-4 shadow-lg mx-auto border-0 mt-4" style="max-width: 900px;">
    <h3 class="mb-4 text-warning fw-bold">✏️ Editar Curso</h3>
    
    <form method="POST">
        <div class="row g-3">
            <div class="col-md-4"><label>Materia</label><input type="text" name="materia" class="form-control" value="<?php echo htmlspecialchars($curso->materia); ?>" required></div>
            <div class="col-md-2"><label>Año</label><input type="text" name="anio_curso" class="form-control" value="<?php echo htmlspecialchars($curso->anio_curso); ?>" required></div>
            <div class="col-md-4"><label>Escuela</label><input type="text" name="escuela" class="form-control" value="<?php echo htmlspecialchars($curso->escuela); ?>" required></div>
            <div class="col-md-2"><label>Cupo</label><input type="number" name="cant_alumnos" class="form-control" value="<?php echo htmlspecialchars($curso->cant_alumnos); ?>"></div>
            <div class="col-12"><label>Dirección</label><input type="text" name="direccion_escuela" class="form-control" value="<?php echo htmlspecialchars($curso->direccion_escuela); ?>"></div>

            <div class="col-12 mt-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="text-muted mb-0">Horarios</h6>
                    <button type="button" class="btn btn-sm btn-success" onclick="agregarFilaHorario()">➕ Agregar Día</button>
                </div>
                
                <div id="contenedor-horarios">
                    <?php if (empty($horarios_existentes)): ?>
                        <script>document.addEventListener('DOMContentLoaded', () => agregarFilaHorario());</script>
                    <?php else: ?>
                        <?php foreach ($horarios_existentes as $h): ?>
                        <div class="row g-2 mb-2 fila-horario">
                            <div class="col-md-4">
                                <select name="dia[]" class="form-select" required>
                                    <option value="Lunes" <?php echo $h->dia_semana == 'Lunes' ? 'selected' : ''; ?>>Lunes</option>
                                    <option value="Martes" <?php echo $h->dia_semana == 'Martes' ? 'selected' : ''; ?>>Martes</option>
                                    <option value="Miércoles" <?php echo $h->dia_semana == 'Miércoles' ? 'selected' : ''; ?>>Miércoles</option>
                                    <option value="Jueves" <?php echo $h->dia_semana == 'Jueves' ? 'selected' : ''; ?>>Jueves</option>
                                    <option value="Viernes" <?php echo $h->dia_semana == 'Viernes' ? 'selected' : ''; ?>>Viernes</option>
                                    <option value="Sábado" <?php echo $h->dia_semana == 'Sábado' ? 'selected' : ''; ?>>Sábado</option>
                                </select>
                            </div>
                            <div class="col-md-3"><input type="time" name="inicio[]" class="form-control" value="<?php echo $h->hora_inicio; ?>" required></div>
                            <div class="col-md-3"><input type="time" name="fin[]" class="form-control" value="<?php echo $h->hora_fin; ?>" required></div>
                            <div class="col-md-2"><button type="button" class="btn btn-danger w-100" onclick="eliminarFila(this)">🗑️</button></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-12 mt-4 d-flex justify-content-between">
                <a href="cursos_lista.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-warning px-5 shadow">Guardar Cambios</button>
            </div>
        </div>
    </form>
</div>
<script>
    function agregarFilaHorario() {
        const div = document.createElement('div');
        div.className = 'row g-2 mb-2 fila-horario';
        div.innerHTML = `
            <div class="col-md-4">
                <select name="dia[]" class="form-select" required>
                    <option value="Lunes">Lunes</option><option value="Martes">Martes</option><option value="Miércoles">Miércoles</option>
                    <option value="Jueves">Jueves</option><option value="Viernes">Viernes</option><option value="Sábado">Sábado</option>
                </select>
            </div>
            <div class="col-md-3"><input type="time" name="inicio[]" class="form-control" required></div>
            <div class="col-md-3"><input type="time" name="fin[]" class="form-control" required></div>
            <div class="col-md-2"><button type="button" class="btn btn-danger w-100" onclick="eliminarFila(this)">🗑️</button></div>
        `;
        document.getElementById('contenedor-horarios').appendChild(div);
    }
    function eliminarFila(btn) { if(document.querySelectorAll('.fila-horario').length > 1) btn.closest('.row').remove(); }
</script>
<?php if ($alerta): ?><script>Swal.fire({icon: '<?php echo $alerta['icon']; ?>', title: '<?php echo $alerta['title']; ?>', text: '<?php echo $alerta['text']; ?>'});</script><?php endif; ?>
<?php include '../../includes/footer.php'; ?>