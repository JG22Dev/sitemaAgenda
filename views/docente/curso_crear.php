<?php
// views/docente/curso_crear.php
require_once '../auth_check.php';
require_once '../../includes/header.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Datos del Curso
    $nombre = "Curso " . date('Y');
    $escuela = $_POST['escuela'];
    $anio = $_POST['anio_curso'];
    $materia = $_POST['materia'];
    $cant = $_POST['cant_alumnos'];
    $dir_escuela = $_POST['direccion_escuela'];

    // Datos de los Horarios
    $dias = $_POST['dia'] ?? [];
    $inicios = $_POST['inicio'] ?? [];
    $fines = $_POST['fin'] ?? [];

    try {
        $pdo->beginTransaction();

        // 1. Insertar el Curso
        $sqlCurso = "INSERT INTO cursos (docente_id, nombre_curso, escuela, direccion_escuela, anio_curso, materia, cant_alumnos) 
                     VALUES (:uid, :nom, :esc, :dir, :anio, :mat, :cant)";
        $stmt = $pdo->prepare($sqlCurso);
        $stmt->execute([
            ':uid' => $usuario_id, ':nom' => $nombre, ':esc' => $escuela,
            ':dir' => $dir_escuela, ':anio' => $anio, ':mat' => $materia, ':cant' => $cant
        ]);
        
        $curso_id_nuevo = $pdo->lastInsertId();
        $hubo_superposicion = false;
        $detalles_superposicion = "";

        // 2. Procesar Horarios con Detección
        for ($i = 0; $i < count($dias); $i++) {
            $dia = $dias[$i];
            $ini = $inicios[$i];
            $fin = $fines[$i];

            if (!empty($dia) && !empty($ini) && !empty($fin)) {
                if ($ini >= $fin) continue; // Ignorar horas inválidas

                // 🛑 DETECTOR DE SUPERPOSICIÓN 🛑
                // Busca si YA existe un horario de este docente, ese día, que se cruce con el nuevo
                $sqlCheck = "SELECT c.materia, c.anio_curso, h.hora_inicio, h.hora_fin 
                             FROM cursos_horarios h
                             INNER JOIN cursos c ON h.curso_id = c.id
                             WHERE c.docente_id = :uid 
                             AND h.dia_semana = :dia 
                             AND (:inicio < h.hora_fin AND :fin > h.hora_inicio)"; 
                             // Lógica: (NuevoInicio < ViejoFin) Y (NuevoFin > ViejoInicio) = Choque
                
                $stmtCheck = $pdo->prepare($sqlCheck);
                $stmtCheck->execute([
                    ':uid' => $usuario_id, 
                    ':dia' => $dia, 
                    ':inicio' => $ini, 
                    ':fin' => $fin
                ]);

                if ($stmtCheck->rowCount() > 0) {
                    $hubo_superposicion = true;
                    $choque = $stmtCheck->fetch();
                    $detalles_superposicion .= "<br>• <strong>$dia</strong> se encima con: " . htmlspecialchars($choque->materia) . " (" . substr($choque->hora_inicio,0,5) . " - " . substr($choque->hora_fin,0,5) . ")";
                }

                // Insertamos igual (el usuario decidirá luego si borrarlo)
                $stmtH = $pdo->prepare("INSERT INTO cursos_horarios (curso_id, dia_semana, hora_inicio, hora_fin) VALUES (?, ?, ?, ?)");
                $stmtH->execute([$curso_id_nuevo, $dia, $ini, $fin]);
            }
        }

        $pdo->commit();

        if ($hubo_superposicion) {
            $_SESSION['alerta_temporal'] = [
                'icon' => 'warning', 
                'title' => '¡Atención: Superposición!', 
                'text' => 'El curso se creó, pero hay horarios superpuestos:' . $detalles_superposicion
            ];
        } else {
            $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Creado', 'text' => 'Curso agendado correctamente sin conflictos.'];
        }

        header('Location: cursos_lista.php');
        exit();

    } catch (PDOException $e) {
        $pdo->rollBack();
        $alerta = ['icon' => 'error', 'title' => 'Error SQL', 'text' => $e->getMessage()];
    }
}
?>
<div class="card p-4 shadow-lg mx-auto border-0 mt-4" style="max-width: 900px;">
    <h3 class="mb-4 text-primary fw-bold">📅 Nuevo Curso Multidía</h3>
    <form method="POST">
        <div class="row g-3">
            <div class="col-12"><h6 class="text-muted border-bottom pb-2">Datos</h6></div>
            <div class="col-md-4"><label>Materia</label><input type="text" name="materia" class="form-control" required></div>
            <div class="col-md-2"><label>Año</label><input type="text" name="anio_curso" class="form-control" required></div>
            <div class="col-md-4"><label>Escuela</label><input type="text" name="escuela" class="form-control" required></div>
            <div class="col-md-2"><label>Cupo</label><input type="number" name="cant_alumnos" class="form-control" value="30"></div>
            <div class="col-12"><label>Dirección</label><input type="text" name="direccion_escuela" class="form-control"></div>

            <div class="col-12 mt-4">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                    <h6 class="text-muted mb-0">Horarios</h6>
                    <button type="button" class="btn btn-sm btn-success" onclick="agregarFilaHorario()">➕ Agregar Día</button>
                </div>
                <div id="contenedor-horarios">
                    <div class="row g-2 mb-2 fila-horario">
                        <div class="col-md-4">
                            <select name="dia[]" class="form-select" required>
                                <option value="">Día...</option>
                                <option value="Lunes">Lunes</option>
                                <option value="Martes">Martes</option>
                                <option value="Miércoles">Miércoles</option>
                                <option value="Jueves">Jueves</option>
                                <option value="Viernes">Viernes</option>
                                <option value="Sábado">Sábado</option>
                            </select>
                        </div>
                        <div class="col-md-3"><input type="time" name="inicio[]" class="form-control" required></div>
                        <div class="col-md-3"><input type="time" name="fin[]" class="form-control" required></div>
                        <div class="col-md-2"><button type="button" class="btn btn-danger w-100" onclick="eliminarFila(this)">🗑️</button></div>
                    </div>
                </div>
            </div>
            
            <div class="col-12 mt-4 d-flex justify-content-between">
                <a href="cursos_lista.php" class="btn btn-secondary">Cancelar</a>
                <button type="submit" class="btn btn-primary px-5 shadow">Guardar Curso</button>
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