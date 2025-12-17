<?php
// views/docente/notas_vista.php
require_once '../auth_check.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

$curso_id = $_GET['curso_id'] ?? null;
// El filtro de cuatrimestre lo dejamos visual, pero traeremos todas las notas para la planilla completa
$cuatrimestre = $_GET['cuatrimestre'] ?? 1;

if (!$curso_id) { header('Location: cursos_lista.php'); exit(); }

// 1. Datos del Curso
$stmt = $pdo->prepare("SELECT * FROM cursos WHERE id = :id AND docente_id = :uid");
$stmt->execute([':id' => $curso_id, ':uid' => $usuario_id]);
$curso = $stmt->fetch();

if (!$curso) { header('Location: cursos_lista.php'); exit(); }

// 2. Traer Alumnos (CONSULTA CORREGIDA CON JOIN)
$sqlAlumnos = "SELECT a.*, i.id as inscripcion_id 
               FROM alumnos a 
               INNER JOIN inscripciones i ON a.id = i.alumno_id 
               WHERE i.curso_id = :cid 
               ORDER BY a.apellido ASC";
$stmtAl = $pdo->prepare($sqlAlumnos);
$stmtAl->execute([':cid' => $curso_id]);
$alumnos = $stmtAl->fetchAll();

// 3. Traer Notas (CONSULTA CORREGIDA)
// Buscamos las notas uniendo con inscripciones para filtrar por el curso
$sqlNotas = "SELECT n.inscripcion_id, n.instancia, n.nota 
             FROM notas n 
             INNER JOIN inscripciones i ON n.inscripcion_id = i.id 
             WHERE i.curso_id = :cid";
$stmtN = $pdo->prepare($sqlNotas);
$stmtN->execute([':cid' => $curso_id]);
$notasRaw = $stmtN->fetchAll();

// 4. Mapear Notas en memoria [inscripcion_id][instancia] = valor
$matriz = [];
foreach ($notasRaw as $n) {
    $matriz[$n->inscripcion_id][$n->instancia] = $n->nota;
}

// 5. DEFINICIÓN DE COLUMNAS (Modelo Completo)
$columnas = [
    'Parcial 1', 'Recuperatorio 1', 
    'Parcial 2', 'Recuperatorio 2', 
    'TP 1', 'TP 2', 'TP 3',
    'Nota Conceptual', 
    'Nota Final'
];

date_default_timezone_set('America/Argentina/Buenos_Aires'); 
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Resumen de Notas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* ESTILOS DE PANTALLA (Normal) */
        .header-print { display: none; }
        .footer-print { display: none; }

        /* ESTILOS DE IMPRESIÓN (Hoja A4 Horizontal) */
        @media print {
            .no-print, .btn, .btn-group, form button, .navbar { display: none !important; }
            body { background-color: white !important; color: black !important; margin: 0; font-family: 'Arial', sans-serif; }
            .card { border: none !important; box-shadow: none !important; padding: 0 !important; }
            
            /* Configuración de la página */
            @page { size: A4 landscape; margin: 10mm; }

            /* Encabezado Personalizado */
            .header-print { 
                display: block !important; 
                margin-bottom: 15px; 
                border-bottom: 2px solid black; 
                padding-bottom: 5px;
            }
            .header-print h2 { margin: 0; font-size: 22px; text-align: center; text-transform: uppercase; margin-bottom: 10px; }
            .header-info { 
                display: flex; 
                justify-content: space-between; 
                font-size: 14px; 
                font-weight: bold;
            }

            /* Tabla compacta */
            .table-responsive { overflow: visible !important; }
            table { width: 100% !important; border-collapse: collapse; font-size: 11px; }
            th, td { border: 1px solid #000 !important; padding: 4px; text-align: center; vertical-align: middle; }
            th { background-color: #eee !important; font-weight: bold; }
            .text-start { text-align: left !important; }
            
            /* Ocultar elementos visuales de pantalla */
            .bg-warning-subtle { background-color: transparent !important; }
            select { appearance: none; border: none; background: transparent; text-align: center; font-weight: bold; padding: 0; }

            /* Pie de página con firmas */
            .footer-print {
                display: block !important;
                margin-top: 50px;
                width: 100%;
            }
            .firma-box {
                float: right;
                width: 300px;
                text-align: center;
                border-top: 1px solid black;
                padding-top: 5px;
            }
        }
    </style>
</head>
<body class="container-fluid mt-4">
    
    <div class="header-print">
        <h2>Planilla de Calificaciones</h2>
        <div class="header-info">
            <span>MATERIA: <?php echo mb_strtoupper($curso->materia); ?></span>
            <span>CURSO: <?php echo $curso->anio_curso; ?></span>
            <span>DOCENTE: <?php echo mb_strtoupper($_SESSION['usuario_apellido'] . " " . $_SESSION['usuario_nombre']); ?></span>
            <span>INSTITUCIÓN: <?php echo mb_strtoupper($curso->escuela); ?></span>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h3 class="text-primary">📋 Estado Académico</h3>
            <h5 class="text-muted"><?php echo htmlspecialchars($curso->materia); ?></h5>
        </div>
        <div>
            <button onclick="window.print()" class="btn btn-dark me-3 shadow">🖨️ Imprimir Planilla</button>
            <a href="notas_planilla.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-primary fw-bold me-2">📝 Cargar Notas</a>
            <a href="alumnos_lista.php?curso_id=<?php echo $curso_id; ?>" class="btn btn-secondary">⬅ Volver</a>
        </div>
    </div>

    <?php if (empty($alumnos)): ?>
        <div class="alert alert-info">Sin alumnos registrados en este curso.</div>
    <?php else: ?>
        
        <form method="POST"> <div class="card shadow-sm p-3">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0 align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start ps-2" style="min-width: 200px;">ALUMNO</th>
                                <?php foreach ($columnas as $col): ?>
                                    <th><?php 
                                        // Abreviaturas para que entren bien en la hoja
                                        $col_short = str_replace('Recuperatorio', 'Rec.', $col);
                                        $col_short = str_replace('Parcial', 'Parc.', $col_short);
                                        $col_short = str_replace('Concepto', 'Conc.', $col_short);
                                        echo $col_short; 
                                    ?></th>
                                <?php endforeach; ?>
                                <th class="bg-warning-subtle text-dark">ESTADO</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alumnos as $al): ?>
                            <tr>
                                <td class="text-start ps-2 fw-bold text-uppercase">
                                    <?php echo htmlspecialchars($al->apellido . " " . $al->nombre); ?>
                                </td>

                                <?php foreach ($columnas as $col): ?>
                                    <?php 
                                        // Recuperamos la nota usando el ID de inscripción
                                        $valor = $matriz[$al->inscripcion_id][$col] ?? '-'; 
                                        
                                        // Estilo rojo si desaprobó (solo pantalla)
                                        $estilo = (is_numeric($valor) && $valor < 7) ? 'text-danger fw-bold' : '';
                                    ?>
                                    <td class="<?php echo $estilo; ?>"><?php echo $valor; ?></td>
                                <?php endforeach; ?>

                                <td>
                                    <?php 
                                        $notaFinal = $matriz[$al->inscripcion_id]['Nota Final'] ?? null;
                                        if ($notaFinal !== null && is_numeric($notaFinal)) {
                                            if ($notaFinal >= 7) echo '<span class="fw-bold text-success">APROBADO</span>';
                                            else echo '<span class="fw-bold text-danger">DESAPROBADO</span>';
                                        } else {
                                            echo '<span class="text-muted small">Cursando</span>';
                                        }
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="footer-print">
                    <div class="firma-box">
                        <strong>Firma del Docente</strong><br>
                        <small><?php echo htmlspecialchars($_SESSION['usuario_nombre'] . " " . $_SESSION['usuario_apellido']); ?></small><br>
                        <small>DNI: <?php echo htmlspecialchars($_SESSION['usuario_dni'] ?? '..................'); ?></small>
                    </div>
                    <div style="float: left; margin-top: 20px;">
                        <small>Fecha de Emisión: <?php echo date('d/m/Y'); ?></small>
                    </div>
                </div>
                
            </div>
        </form>

    <?php endif; ?>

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