<?php

// 1. Configuración de errores para ver si algo falla (Solo para desarrollo)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

// 2. Conexión a Base de Datos
// Ajusta la ruta si es necesario. Si register.php está en la raíz, esto es correcto.
if (file_exists('config/db.php')) {
    require_once 'config/db.php';
} else {
    die("Error Crítico: No se encuentra el archivo config/db.php");
}

// 3. Si ya está logueado, sacar de aquí
if (isset($_SESSION['usuario_id'])) {
    header('Location: views/dashboard.php');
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
                // Insertar Usuario (TEXTO PLANO POR AHORA)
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
                    ':password' => $password, // Contraseña sin hash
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
        body { background-color: #f8f9fa; }
        .card-registro { max-width: 600px; margin: 50px auto; border: none; border-radius: 15px; }
    </style>
</head>
<body>
    
    <div class="container">
        <div class="card card-registro shadow-lg p-4">
            <h2 class="card-title text-center mb-4 text-primary fw-bold">Registro de Docente</h2>
            <p class="text-center text-muted mb-4">Completa tus datos para acceder al sistema</p>
            
            <form method="POST" action="register.php">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="nombre" class="form-label">Nombre</label>
                        <input type="text" class="form-control" id="nombre" name="nombre" required 
                               value="<?php echo isset($nombre) ? htmlspecialchars($nombre) : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="apellido" class="form-label">Apellido</label>
                        <input type="text" class="form-control" id="apellido" name="apellido" required
                               value="<?php echo isset($apellido) ? htmlspecialchars($apellido) : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="dni" class="form-label">DNI / Identificación</label>
                        <input type="text" class="form-control" id="dni" name="dni" required
                               value="<?php echo isset($dni) ? htmlspecialchars($dni) : ''; ?>">
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Correo Electrónico</label>
                        <input type="email" class="form-control" id="email" name="email" required
                               value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
                    </div>
                    <div class="col-12">
                        <label for="direccion" class="form-label">Dirección</label>
                        <input type="text" class="form-control" id="direccion" name="direccion" required
                               value="<?php echo isset($direccion) ? htmlspecialchars($direccion) : ''; ?>">
                    </div>
                    <div class="col-12">
                        <label for="password" class="form-label">Contraseña</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                        <div class="form-text">Usa una contraseña segura.</div>
                    </div>
                    
                    <div class="col-12 mt-4">
                        <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Registrarse</button>
                    </div>
                </div>
            </form>

            <hr class="my-4">
            <p class="text-center">¿Ya tienes cuenta? <a href="login.php" class="fw-bold text-decoration-none">Inicia Sesión</a></p>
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