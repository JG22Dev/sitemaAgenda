<?php
// views/docente/calendario.php
require_once '../auth_check.php';
require_once '../../includes/header.php';

if ($usuario_rol !== 'docente') { header('Location: ../dashboard.php'); exit(); }

// 1. Obtener Horarios
// Nota: Traemos c.id para calcular el color único por materia
$sql = "SELECT c.id as curso_id, c.materia, c.anio_curso, c.escuela, h.dia_semana, h.hora_inicio, h.hora_fin
        FROM cursos_horarios h
        INNER JOIN cursos c ON h.curso_id = c.id
        WHERE c.docente_id = :uid
        ORDER BY h.hora_inicio ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([':uid' => $usuario_id]);
$todos_horarios = $stmt->fetchAll();

// 2. Configuración de la Grilla
$hora_inicio_agenda = 7; 
$hora_fin_agenda = 23;   
$pixels_por_hora = 60;   

// PALETA DE COLORES PASTELES (Formato R, G, B para poder usar transparencia)
$colores_pastel = [
    '54, 162, 235',   // Azul Suave
    '255, 99, 132',   // Rojo/Rosa Suave
    '75, 192, 192',   // Verde Teal
    '255, 206, 86',   // Amarillo Ocre
    '153, 102, 255',  // Violeta
    '255, 159, 64',   // Naranja
    '201, 203, 207',  // Gris
    '100, 221, 23'    // Verde Lima
];

function calcularPosicion($hora_time, $inicio_agenda, $px_hora) {
    list($h, $m) = explode(':', $hora_time);
    $minutos_reales = ($h * 60) + $m;
    $minutos_inicio_agenda = $inicio_agenda * 60;
    return ($minutos_reales - $minutos_inicio_agenda) * ($px_hora / 60);
}

// Organizar por días
$agenda = ['Lunes' => [], 'Martes' => [], 'Miércoles' => [], 'Jueves' => [], 'Viernes' => []];

foreach ($todos_horarios as $item) {
    if (isset($agenda[$item->dia_semana])) {
        // Cálculos de posición
        $top = calcularPosicion($item->hora_inicio, $hora_inicio_agenda, $pixels_por_hora);
        $fin_px = calcularPosicion($item->hora_fin, $hora_inicio_agenda, $pixels_por_hora);
        $height = $fin_px - $top;
        
        $item->style_top = $top;
        $item->style_height = $height;

        // --- ASIGNACIÓN DE COLOR INTELIGENTE ---
        // Usamos el ID del curso para elegir siempre el mismo color de la lista
        // El operador % (módulo) asegura que si se acaban los colores, vuelve a empezar
        $indice_color = $item->curso_id % count($colores_pastel);
        $item->color_base = $colores_pastel[$indice_color];
        
        $agenda[$item->dia_semana][] = $item;
    }
}
?>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <h2 class="text-primary">📅 Agenda Semanal Visual</h2>
    <div>
        <button onclick="window.print()" class="btn btn-dark btn-lg shadow me-2">🖨️ IMPRIMIR</button>
        <a href="curso_crear.php" class="btn btn-success me-2">➕ Agendar</a>
        <a href="cursos_lista.php" class="btn btn-secondary">⬅ Volver</a>
    </div>
</div>

<div class="container-fluid p-0 mb-5">
    <div class="d-flex">
        
        <div class="d-flex flex-column text-end pe-2 text-muted" style="width: 50px; margin-top: 40px;">
            <?php for($h = $hora_inicio_agenda; $h <= $hora_fin_agenda; $h++): ?>
                <div style="height: <?php echo $pixels_por_hora; ?>px; border-top: 1px solid #ddd; font-size: 12px;">
                    <?php echo str_pad($h, 2, '0', STR_PAD_LEFT) . ":00"; ?>
                </div>
            <?php endfor; ?>
        </div>

        <div class="flex-grow-1 d-flex">
            <?php 
            $dias = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes']; 
            foreach ($dias as $dia): 
            ?>
                <div class="flex-fill border-start border-end position-relative" style="background-color: #fcfcfc;">
                    <div class="text-center fw-bold text-white bg-primary py-2 text-uppercase mb-0 border-bottom border-dark">
                        <?php echo $dia; ?>
                    </div>
                    
                    <div class="position-relative" style="height: <?php echo ($hora_fin_agenda - $hora_inicio_agenda + 1) * $pixels_por_hora; ?>px;">
                        
                        <?php for($h = 0; $h <= ($hora_fin_agenda - $hora_inicio_agenda); $h++): ?>
                            <div style="position: absolute; top: <?php echo $h * $pixels_por_hora; ?>px; width: 100%; border-top: 1px dotted #e0e0e0;"></div>
                        <?php endfor; ?>

                        <?php if (!empty($agenda[$dia])): ?>
                            <?php foreach ($agenda[$dia] as $c): ?>
                                <div class="evento-calendario shadow-sm" 
                                     style="
                                        top: <?php echo $c->style_top; ?>px; 
                                        height: <?php echo $c->style_height; ?>px;
                                        /* COLOR DINÁMICO: Fondo con 85% opacidad, Borde 100% sólido */
                                        background-color: rgba(<?php echo $c->color_base; ?>, 0.85);
                                        border-left: 5px solid rgba(<?php echo $c->color_base; ?>, 1);
                                     ">
                                    
                                    <div class="fw-bold text-truncate" style="font-size: 13px; text-shadow: 0px 0px 2px rgba(0,0,0,0.1);">
                                        <?php echo htmlspecialchars($c->materia); ?>
                                    </div>
                                    <div style="font-size: 11px;">
                                        <?php echo substr($c->hora_inicio, 0, 5); ?> - <?php echo substr($c->hora_fin, 0, 5); ?>
                                    </div>
                                    <div class="small fst-italic text-truncate" style="font-size: 10px;">
                                        <?php echo htmlspecialchars($c->escuela); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<style>
    /* ESTILOS COMUNES */
    .evento-calendario {
        position: absolute;
        width: 94%;
        left: 3%;
        color: white; /* Texto blanco para resaltar sobre colores pasteles */
        padding: 3px 5px;
        border-radius: 4px;
        overflow: hidden;
        z-index: 10;
        transition: transform 0.2s;
        border: 1px solid rgba(0,0,0,0.1); /* Borde sutil */
    }
    
    .evento-calendario:hover {
        z-index: 20;
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0,0,0,0.3) !important;
        opacity: 1 !important; /* Quitar transparencia al pasar mouse */
    }

    /* ESTILOS DE IMPRESIÓN */
    @media print {
        body { background: white; -webkit-print-color-adjust: exact; }
        @page { size: A4 landscape; margin: 5mm; }
        
        .evento-calendario {
            /* Al imprimir, hacemos los colores más transparentes para ahorrar tinta y ver cruces */
            opacity: 0.7 !important; 
            color: black !important; /* Texto negro en papel */
            border: 1px solid #666;
            box-shadow: none !important;
        }
        
        .container-fluid { overflow: visible; }
    }
</style>

<?php include '../../includes/footer.php'; ?>