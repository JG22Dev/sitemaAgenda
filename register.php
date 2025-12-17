<?php
// register.php
// 1. Configuración de errores (Solo para desarrollo)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// 2. Conexión a Base de Datos
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
} else {
    die("Error Crítico: No se encuentra el archivo config/db.php");
}

// 3. Si ya está logueado, redirigir
if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['usuario_rol'] == 'admin') {
        header('Location: views/admin/docentes_crud.php');
    } else {
        header('Location: views/docente/cursos_lista.php');
    }
    exit();
}

$alerta = null;

// 4. Procesar Formulario
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $dni = trim($_POST['dni'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $direccion = trim($_POST['direccion'] ?? '');
    $password = $_POST['password'] ?? ''; 

    // Validaciones
    if (empty($nombre) || empty($apellido) || empty($dni) || empty($email) || empty($password) || empty($direccion)) {
        $alerta = ['icon' => 'error', 'title' => 'Error de Validación', 'text' => 'Todos los campos son obligatorios.'];
    } else {
        try {
            // Verificar si existe el email
            $sql_check = "SELECT id FROM usuarios WHERE email = :email";
            $stmt_check = $pdo->prepare($sql_check);
            $stmt_check->bindParam(':email', $email);
            $stmt_check->execute();
            
            if ($stmt_check->rowCount() > 0) {
                $alerta = ['icon' => 'warning', 'title' => 'Email ya Registrado', 'text' => 'Ya existe un usuario con este correo electrónico.'];
            } else {
                // Insertar Usuario
                $rol = 'docente'; 
                $sql_insert = "INSERT INTO usuarios (nombre, apellido, dni, email, direccion, password, rol) 
                               VALUES (:nombre, :apellido, :dni, :email, :direccion, :password, :rol)";
                $stmt_insert = $pdo->prepare($sql_insert);
                
                $stmt_insert->execute([
                    ':nombre' => $nombre,
                    ':apellido' => $apellido,
                    ':dni' => $dni,
                    ':email' => $email,
                    ':direccion' => $direccion,
                    ':password' => $password, 
                    ':rol' => $rol
                ]);

                // Guardar alerta en sesión para mostrarla en el login
                $_SESSION['alerta_temporal'] = [
                    'icon' => 'success',
                    'title' => '¡Registro Exitoso!',
                    'text' => 'Tu cuenta ha sido creada. Ahora puedes iniciar sesión.'
                ];
                header('Location: login.php');
                exit();
            }
        } catch (PDOException $e) {
            $alerta = ['icon' => 'error', 'title' => 'Error del Servidor', 'text' => 'Error al registrar: ' . $e->getMessage()];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 0; /* Un poco de espacio arriba y abajo en móviles */

            /* --- MISMO FONDO QUE EL LOGIN --- */
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.85), rgba(255, 255, 255, 0.85)),
                url('assets/img/image.png'); 
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }
        
        .card-registro { 
            max-width: 600px; 
            width: 100%;
            border: none; 
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); /* Sombra suave */
            background-color: white; 
        }
        
        .card-header {
            background-color: white;
            border-bottom: none;
            padding-top: 2rem;
            text-align: center;
        }
    </style>
</head>
<body>
    
    <div class="container d-flex justify-content-center">
        <div class="card card-registro p-4">
            
            <div class="card-header">
                <h2 class="text-primary fw-bold">Registro de Docente</h2>
                <p class="text-muted">Completa tus datos para acceder al sistema</p>
            </div>
            
            <div class="card-body">
                <form method="POST" action="register.php">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nombre" class="form-label fw-bold text-secondary">Nombre</label>
                            <input type="text" class="form-control" id="nombre" name="nombre" required 
                                   value="<?php echo isset($nombre) ? htmlspecialchars($nombre) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="apellido" class="form-label fw-bold text-secondary">Apellido</label>
                            <input type="text" class="form-control" id="apellido" name="apellido" required
                                   value="<?php echo isset($apellido) ? htmlspecialchars($apellido) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="dni" class="form-label fw-bold text-secondary">DNI</label>
                            <input type="number" class="form-control" id="dni" name="dni" required min="0"
                                   value="<?php echo isset($dni) ? htmlspecialchars($dni) : ''; ?>">
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label fw-bold text-secondary">Email</label>
                            <input type="email" class="form-control" id="email" name="email" required
                                   value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                        </div>
                        <div class="col-12">
                            <label for="direccion" class="form-label fw-bold text-secondary">Dirección</label>
                            <input type="text" class="form-control" id="direccion" name="direccion" required
                                   value="<?php echo isset($direccion) ? htmlspecialchars($direccion) : ''; ?>">
                        </div>
                        <div class="col-12">
                            <label for="password" class="form-label fw-bold text-secondary">Contraseña</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                            <div class="form-text">Te recomendamos usar una contraseña segura.</div>
                        </div>
                        
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold shadow-sm">Crear Cuenta</button>
                        </div>
                    </div>
                </form>

                <hr class="my-4">
                <p class="text-center mb-0">¿Ya tienes cuenta? <a href="login.php" class="fw-bold text-decoration-none">Inicia Sesión</a></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if ($alerta): ?>
    <script>
        Swal.fire({
            icon: '<?php echo $alerta['icon']; ?>',
            title: '<?php echo $alerta['title']; ?>',
            text: '<?php echo $alerta['text']; ?>',
            confirmButtonText: 'Entendido'
        });
    </script>
    <?php endif; ?>
</body>
</html>