<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema Agenda</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body { background-color: #f8f9fa; }
        .navbar-brand { font-weight: bold; }
        
        /* ESTILOS GLOBALES DE IMPRESIÓN (Para que funcionen en todas las páginas) */
        @media print {
            .no-print, .navbar, .btn, .btn-group, footer { display: none !important; }
            body { background: white; margin: 0; }
            .card { border: none; shadow: none; }
            @page { margin: 10mm; }
        }
    </style>
</head>
<body>

<?php if (isset($_SESSION['usuario_rol'])): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 no-print">
  <div class="container">
    <a class="navbar-brand" href="#">📅 Agenda Escolar</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        
        <?php if ($_SESSION['usuario_rol'] == 'docente'): ?>
            <li class="nav-item">
                <a class="nav-link active" href="/sistemaAgenda/views/docente/cursos_lista.php">Mis Cursos</a>
            </li>
        <?php endif; ?>

          <?php if ($_SESSION['usuario_rol'] == 'admin'): ?>
        <li class="nav-item">
            <a class="nav-link active" href="/sistemaAgenda/views/admin/docentes_crud.php">Docentes</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="/sistemaAgenda/views/admin/cursos_todos.php">Cursos Globales</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="/sistemaAgenda/views/admin/alumnos_globales.php">Alumnos Globales</a>
        </li>
        <?php endif; ?>

      </ul>
      <div class="d-flex text-white align-items-center">
          <span class="me-3">Hola, <?php echo htmlspecialchars($_SESSION['usuario_nombre'] ?? 'Usuario'); ?></span>
          <a href="/sistemaAgenda/logout.php" class="btn btn-sm btn-danger">Salir</a>
      </div>
    </div>
  </div>
</nav>
<?php endif; ?>

<div class="container">