<?php
// views/docente/alumno_crear.php
require_once '../auth_check.php';

// =======================================================================
// 1. MINI-API PARA AUTOCOMPLETADO (AJAX)
// =======================================================================
if (isset($_GET['ajax_check_dni'])) {
    header('Content-Type: application/json');
    $dniBusca = $_GET['ajax_check_dni'];
    
    $stmt = $pdo->prepare("SELECT * FROM alumnos WHERE dni = :dni LIMIT 1");
    $stmt->execute([':dni' => $dniBusca]);
    $alumno = $stmt->fetch(PDO::FETCH_ASSOC); 
    
    if ($alumno) {
        echo json_encode(['existe' => true, 'datos' => $alumno]);
    } else {
        echo json_encode(['existe' => false]);
    }
    exit; 
}

// =======================================================================
// 2. LÓGICA DE GUARDADO
// =======================================================================

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$curso_id = $_REQUEST['curso_id'] ?? null;
if (!$curso_id) { header('Location: cursos_lista.php'); exit(); }

$alerta = null;

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre']);
    $apellido = trim($_POST['apellido']);
    $dni = trim($_POST['dni']);
    $direccion = trim($_POST['direccion']);
    
    if (empty($nombre) || empty($apellido) || empty($dni)) {
        $alerta = ['icon' => 'error', 'title' => 'Faltan datos', 'text' => 'Datos obligatorios vacíos.'];
    } else {
        try {
            $pdo->beginTransaction();

            // ---------------------------------------------------------
            // 🛡️ PASO 1: VERIFICAR EL CUPO ANTES DE HACER NADA
            // ---------------------------------------------------------
            // a) Obtener límite del curso
            $stmtCurso = $pdo->prepare("SELECT cant_alumnos FROM cursos WHERE id = :cid");
            $stmtCurso->execute([':cid' => $curso_id]);
            $limite = $stmtCurso->fetch()->cant_alumnos ?? 30; // 30 por defecto si falla

            // b) Contar inscriptos actuales
            $stmtCount = $pdo->prepare("SELECT COUNT(*) as total FROM inscripciones WHERE curso_id = :cid");
            $stmtCount->execute([':cid' => $curso_id]);
            $total_actual = $stmtCount->fetch()->total;

            // c) Verificar si el alumno YA está en este curso (para no contar doble si solo actualiza datos)
            // Primero buscamos el ID del alumno por DNI
            $stmtBuscaID = $pdo->prepare("SELECT id FROM alumnos WHERE dni = :dni");
            $stmtBuscaID->execute([':dni' => $dni]);
            $alumno_existente_check = $stmtBuscaID->fetch();
            
            $ya_esta_inscripto = false;
            if ($alumno_existente_check) {
                $checkInsc = $pdo->prepare("SELECT id FROM inscripciones WHERE alumno_id = :aid AND curso_id = :cid");
                $checkInsc->execute([':aid' => $alumno_existente_check->id, ':cid' => $curso_id]);
                if ($checkInsc->rowCount() > 0) $ya_esta_inscripto = true;
            }

            // 🛑 EL FRENO DE MANO: Si está lleno Y el alumno NO está inscripto todavía
            if ($total_actual >= $limite && !$ya_esta_inscripto) {
                $alerta = [
                    'icon' => 'error', 
                    'title' => '⛔ Cupo Completo', 
                    'text' => "No se puede inscribir. Hay $total_actual de $limite alumnos permitidos."
                ];
                $pdo->rollBack(); // Cancelamos todo
            } else {
                
                // ---------------------------------------------------------
                // 🟢 PASO 2: SI HAY LUGAR (O YA ESTABA), PROCEDEMOS
                // ---------------------------------------------------------
                
                if ($alumno_existente_check) {
                    // --- ALUMNO EXISTE EN LA ESCUELA ---
                    $alumno_id = $alumno_existente_check->id;

                    // 1. Actualizamos datos personales (Nombre/Dirección)
                    $sqlUp = "UPDATE alumnos SET nombre = :nom, apellido = :ape, direccion = :dir WHERE id = :id";
                    $stmtUp = $pdo->prepare($sqlUp);
                    $stmtUp->execute([':nom' => $nombre, ':ape' => $apellido, ':dir' => $direccion, ':id' => $alumno_id]);

                    // 2. Si no estaba inscripto en este curso, lo inscribimos
                    if (!$ya_esta_inscripto) {
                        $stmtInsc = $pdo->prepare("INSERT INTO inscripciones (alumno_id, curso_id) VALUES (:aid, :cid)");
                        $stmtInsc->execute([':aid' => $alumno_id, ':cid' => $curso_id]);
                        $mensaje = "Alumno encontrado e inscripto. Datos actualizados.";
                    } else {
                        $mensaje = "El alumno ya estaba en la lista (solo se actualizaron sus datos).";
                    }

                } else {
                    // --- ALUMNO TOTALMENTE NUEVO ---
                    // 1. Crear Alumno
                    $stmtIns = $pdo->prepare("INSERT INTO alumnos (nombre, apellido, dni, direccion) VALUES (:nom, :ape, :dni, :dir)");
                    $stmtIns->execute([':nom' => $nombre, ':ape' => $apellido, ':dni' => $dni, ':dir' => $direccion]);
                    $alumno_id = $pdo->lastInsertId();

                    // 2. Inscribir
                    $stmtInsc = $pdo->prepare("INSERT INTO inscripciones (alumno_id, curso_id) VALUES (:aid, :cid)");
                    $stmtInsc->execute([':aid' => $alumno_id, ':cid' => $curso_id]);
                    
                    $mensaje = "Alumno nuevo creado e inscripto.";
                }

                $pdo->commit();
                $_SESSION['alerta_temporal'] = ['icon' => 'success', 'title' => 'Listo', 'text' => $mensaje];
                header("Location: alumnos_lista.php?curso_id=" . $curso_id);
                exit();
            }

        } catch (PDOException $e) { 
            if ($pdo->inTransaction()) $pdo->rollBack();
            $alerta = ['icon' => 'error', 'title' => 'Error', 'text' => $e->getMessage()]; 
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Inscribir Alumno</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="container mt-5">
    <div class="card shadow p-4 mx-auto" style="max-width: 600px;">
        <h3 class="mb-4 text-primary">Inscribir / Buscar Alumno</h3>
        
        <div class="alert alert-info py-2">
            <small>🤖 <strong>Sistema Inteligente:</strong> Escribe el DNI. Si existe, traerá los datos. Si cambias el número, los campos se limpiarán.</small>
        </div>

        <form method="POST">
            <input type="hidden" name="curso_id" value="<?php echo htmlspecialchars($curso_id); ?>">
            <div class="row g-3">
                
                <div class="col-12">
                    <label class="fw-bold">DNI (Escribe aquí)</label>
                    <div class="input-group">
                        <input type="number" id="inputDni" name="dni" class="form-control form-control-lg" required min="0" placeholder="Ingresa DNI..." autocomplete="off">
                        <span class="input-group-text bg-white">🔍</span>
                    </div>
                    <div id="feedback-dni" class="form-text" style="min-height: 20px;"></div>
                </div>

                <div class="col-md-6">
                    <label>Nombre</label>
                    <input type="text" id="inputNombre" name="nombre" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label>Apellido</label>
                    <input type="text" id="inputApellido" name="apellido" class="form-control" required>
                </div>
                <div class="col-12">
                    <label>Dirección</label>
                    <input type="text" id="inputDireccion" name="direccion" class="form-control">
                </div>
                
                <div class="col-12 mt-4 d-flex justify-content-between">
                    <a href="alumnos_lista.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-secondary">Cancelar</a>
                    <button type="submit" class="btn btn-success fw-bold px-4">Guardar / Inscribir</button>
                </div>
            </div>
        </form>
    </div>

    <script>
        const inputDni = document.getElementById('inputDni');
        const inputNombre = document.getElementById('inputNombre');
        const inputApellido = document.getElementById('inputApellido');
        const inputDireccion = document.getElementById('inputDireccion');
        const feedback = document.getElementById('feedback-dni');

        function limpiarCampos() {
            inputNombre.value = '';
            inputApellido.value = '';
            inputDireccion.value = '';
        }

        inputDni.addEventListener('input', function() {
            let dni = this.value;

            if (dni.length > 5) { 
                fetch(`alumno_crear.php?ajax_check_dni=${dni}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.existe) {
                            inputNombre.value = data.datos.nombre;
                            inputApellido.value = data.datos.apellido;
                            inputDireccion.value = data.datos.direccion;
                            feedback.innerHTML = "✅ Alumno encontrado.";
                            feedback.className = "form-text text-success fw-bold";
                        } else {
                            limpiarCampos();
                            feedback.innerHTML = "✨ Alumno nuevo (Completa los datos).";
                            feedback.className = "form-text text-muted";
                        }
                    })
                    .catch(error => console.error('Error:', error));
            } else {
                limpiarCampos();
                feedback.innerHTML = "";
            }
        });
    </script>

    <?php if ($alerta): ?><script>Swal.fire({icon: '<?php echo $alerta['icon']; ?>', title: '<?php echo $alerta['title']; ?>', text: '<?php echo $alerta['text']; ?>'});</script><?php endif; ?>
</body>
</html>