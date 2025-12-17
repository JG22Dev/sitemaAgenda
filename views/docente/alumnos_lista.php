<?php
// views/docente/alumnos_lista.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$curso_id = $_GET['curso_id'] ?? null;
$busqueda = trim($_GET['q'] ?? ''); 

if (!$curso_id) { header('Location: cursos_lista.php'); exit(); }

// Validar curso y docente
$stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = :id AND docente_id = :uid");
$stmt->execute([':id' => $curso_id, ':uid' => $usuario_id]);
$curso = $stmt->fetch();

if (!$curso) { header('Location: cursos_lista.php'); exit(); }

// CONSULTA DE ALUMNOS (Inscripciones + Alumnos)
$sql = "SELECT a.*, i.id as inscripcion_id 
        FROM alumnos a 
        INNER JOIN inscripciones i ON a.id = i.alumno_id 
        WHERE i.curso_id = :cid";

$params = [':cid' => $curso_id];

// 🔎 LÓGICA DE BÚSQUEDA (Nombre, Apellido O DNI)
if (!empty($busqueda)) {
    $sql .= " AND (a.apellido LIKE :busq OR a.nombre LIKE :busq OR a.dni LIKE :busq)";
    $params[':busq'] = "%" . $busqueda . "%"; 
}

$sql .= " ORDER BY a.apellido, a.nombre";
$stmtAl = $pdo->prepare($sql);
$stmtAl->execute($params);
$alumnos = $stmtAl->fetchAll();

$columnas_asistencia = 20; 
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Lista de Alumnos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        .header-print { display: none; }
        
        @media print {
            .no-print, .btn, .btn-group, form { display: none !important; }
            body { background: white; font-family: 'Arial', sans-serif; margin: 0; }
            @page { size: A4 portrait; margin: 10mm; }
            
            .col-info, .acciones-col { display: none; } 
            .col-asistencia { display: table-cell !important; }
            
            table { width: 100%; border-collapse: collapse; font-size: 11px; table-layout: fixed; }
            
            th, td { 
                border: 1px solid #000 !important; 
                color: #000 !important; 
                background-color: white !important; 
                padding: 4px;
            }

            thead th { height: 80px; vertical-align: bottom; text-align: center; }
            .th-fecha span { writing-mode: vertical-rl; transform: rotate(180deg); display: block; margin: 0 auto; }
            
            .th-alumno { width: 30%; text-align: left; vertical-align: middle; }
            .th-fecha { width: 3.5%; }
            
            tbody tr { height: 7mm; }

            .header-print { display: block !important; margin-bottom: 10px; border-bottom: 2px solid black; }
            .header-print h2 { margin: 0; font-size: 18px; text-align: center; }
            .header-info { display: flex; justify-content: space-between; font-size: 12px; }
            .footer-print { position: fixed; bottom: 0; width: 100%; text-align: center; font-size: 10px; border-top: 1px solid black; }
        }
        .col-asistencia { display: none; }
    </style>
</head>
<body class="container mt-4">

    <div class="header-print">
        <h2>Registro de Asistencia / Calificaciones</h2>
        <div class="header-info">
            <span><strong>Materia:</strong> <?php echo mb_strtoupper($curso->materia); ?></span>
            <span><strong>Año:</strong> <?php echo $curso->anio_curso; ?></span>
            <span><strong>Docente:</strong> <?php echo $_SESSION['usuario_apellido']; ?></span>
        </div>
    </div>

    <div class="no-print">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h3 class="text-primary mb-0"><?php echo htmlspecialchars($curso->materia); ?></h3>
                <small class="text-muted"><?php echo htmlspecialchars($curso->escuela); ?></small>
            </div>
            <div>
                <a href="cursos_lista.php" class="btn btn-outline-secondary">⬅ Volver</a>
                
                <a href="notas_planilla.php?curso_id=<?php echo $curso->id; ?>" class="btn btn-primary fw-bold">📝 Cargar Notas</a>
                
                <a href="notas_vista.php?curso_id=<?php echo $curso->id; ?>" class="btn btn-info text-white fw-bold">👁️ Ver Notas</a>
                <a href="alumno_crear.php?curso_id=<?php echo $curso->id; ?>" class="btn btn-success fw-bold">➕ Inscribir</a>
            </div>
        </div>

        <div class="card bg-light mb-4 p-3 shadow-sm">
            <form method="GET" class="row g-2 align-items-center">
                <input type="hidden" name="curso_id" value="<?php echo $curso_id; ?>">
                <div class="col-auto"><label class="fw-bold">🔍 Buscar:</label></div>
                <div class="col">
                    <input type="text" name="q" class="form-control" placeholder="Apellido, Nombre o DNI..." value="<?php echo htmlspecialchars($busqueda); ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Buscar</button>
                    <?php if($busqueda): ?><a href="alumnos_lista.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-outline-danger">X</a><?php endif; ?>
                </div>
                <div class="col-auto ms-auto">
                     <button type="button" onclick="window.print()" class="btn btn-dark">🖨️ Imprimir Asistencia</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (empty($alumnos)): ?>
        <div class="alert alert-warning text-center">
            <?php echo $busqueda ? 'No se encontraron alumnos con esa búsqueda.' : 'No hay alumnos cargados en este curso.'; ?>
        </div>
    <?php else: ?>
        <table class="table table-striped table-hover shadow-sm align-middle">
            <thead>
                <tr class="table-dark"> 
                    <th class="th-alumno">APELLIDO Y NOMBRE</th>
                    <th class="col-info">DNI</th>
                    <th class="col-info">Domicilio</th>
                    <th class="col-info no-print text-center">Acciones</th>
                    
                    <?php for($i=0; $i < $columnas_asistencia; $i++): ?>
                        <th class="col-asistencia th-fecha"><span>___ / ___</span></th>
                    <?php endfor; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($alumnos as $al): ?>
                <tr>
                    <td class="fw-bold text-uppercase"><?php echo htmlspecialchars($al->apellido . ", " . $al->nombre); ?></td>
                    <td class="col-info"><?php echo htmlspecialchars($al->dni); ?></td>
                    <td class="col-info"><?php echo htmlspecialchars($al->direccion); ?></td>
                    
                    <td class="col-info no-print text-center">
                        <a href="alumno_editar.php?id=<?php echo $al->id; ?>&curso_id=<?php echo $curso_id; ?>" class="btn btn-sm btn-warning">✏️</a>
                        <button onclick="confirmarEliminarAlumno(<?php echo $al->id; ?>)" class="btn btn-sm btn-danger">🗑️</button>
                    </td>

                    <?php for($i=0; $i < $columnas_asistencia; $i++): ?>
                        <td class="col-asistencia"></td>
                    <?php endfor; ?>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <div class="footer-print">Ref: P=Presente A=Ausente | Firma: _______________________</div>

    <script>
        function confirmarEliminarAlumno(id) {
            Swal.fire({
                title: '¿Quitar del curso?', text: "Se borrarán sus notas de este curso.", icon: 'warning',
                showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: 'Sí, quitar'
            }).then((r) => { if (r.isConfirmed) window.location.href = 'alumno_eliminar.php?id=' + id + '&curso_id=<?php echo $curso_id; ?>'; })
        }
    </script>
    
    <?php if (isset($_SESSION['alerta_temporal'])): ?>
    <script>
        Swal.fire({
            icon: '<?php echo $_SESSION['alerta_temporal']['icon']; ?>',
            title: '<?php echo $_SESSION['alerta_temporal']['title']; ?>',
            text: '<?php echo $_SESSION['alerta_temporal']['text']; ?>'
        });
    </script>
    <?php unset($_SESSION['alerta_temporal']); endif; ?>
</body>
</html>