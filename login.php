<?php
// login.php
session_start();

// CORRECCIÓN AQUÍ: La ruta correcta es 'config/db.php' (sin los puntos ..)
require_once 'config/db.php';

if (isset($_SESSION['usuario_id'])) {
    if ($_SESSION['usuario_rol'] == 'admin') {
        header('Location: views/admin/docentes_crud.php');
    } else {
        header('Location: views/docente/cursos_lista.php');
    }
    exit();
}

$mensaje_error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        $mensaje_error = 'Por favor, completa todos los campos.';
    } else {
        try {
            // Buscar usuario
            $stmt = $pdo->prepare("SELECT id, email, password, rol, nombre, apellido FROM usuarios WHERE email = :email LIMIT 1");
            $stmt->execute([':email' => $email]);
            $usuario = $stmt->fetch();

            if ($usuario && $password === $usuario->password) {
                // Login exitoso
                $_SESSION['usuario_id'] = $usuario->id;
                $_SESSION['usuario_email'] = $usuario->email;
                $_SESSION['usuario_rol'] = $usuario->rol;
                $_SESSION['usuario_nombre'] = $usuario->nombre;
                $_SESSION['usuario_apellido'] = $usuario->apellido;

                // Redirección
                if ($usuario->rol == 'admin') {
                    header('Location: views/admin/docentes_crud.php');
                } else {
                    header('Location: views/docente/cursos_lista.php');
                }
                exit();

            } else {
                $mensaje_error = 'Email o contraseña incorrectos.';
            }

        } catch (PDOException $e) {
            $mensaje_error = 'Error de conexión: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            
            /* --- FONDO CON EFECTO "LAVADO" (ATENUADO) --- */
            background-image: 
                linear-gradient(rgba(255, 255, 255, 0.58), rgba(255, 255, 255, 0.85)), /* Capa blanca semi-transparente */
                url('assets/img/WhatsApp\ Image\ 2025-12-07\ at\ 12.52.52\ PM.jpeg'); /* <--- CAMBIA EL NOMBRE DE TU IMAGEN AQUÍ */
            
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            background-attachment: fixed;
        }

        .card-login {
            max-width: 400px;
            width: 100%;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1); 
            background-color: white; /* Asegura que la tarjeta sea blanca sólida */
        }
    </style>
</head>
<body class="bg-light">

    <div class="card card-login shadow p-4">
        <div class="text-center mb-4">
            <h2 class="text-primary fw-bold">Bienvenido</h2>
            <p class="text-muted">Ingresa tus credenciales para continuar</p>
        </div>
        
        <form method="POST">
            <div class="mb-3">
                <label for="email" class="form-label">Correo Electrónico</label>
                <input type="email" class="form-control" id="email" name="email" placeholder="ejemplo@email.com" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Contraseña</label>
                <input type="password" class="form-control" id="password" name="password" placeholder="Tu contraseña" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 py-2">Ingresar</button>
        </form>

        <hr class="my-4">

        <div class="text-center">
            <p class="mb-0">¿Eres docente y no tienes cuenta?</p>
            <a href="register.php" class="text-decoration-none fw-bold">Regístrate aquí</a>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php if (!empty($mensaje_error)): ?>
    <script>
        Swal.fire({
            icon: 'error',
            title: 'Error de Acceso',
            text: '<?php echo $mensaje_error; ?>',
            confirmButtonText: 'Intentar de nuevo'
        });
    </script>
    <?php endif; ?>

    <?php 
    if (isset($_SESSION['alerta_temporal'])) {
        $temp = $_SESSION['alerta_temporal'];
        echo "<script>
                Swal.fire({
                    icon: '{$temp['icon']}',
                    title: '{$temp['title']}',
                    text: '{$temp['text']}'
                });
            </script>";
        unset($_SESSION['alerta_temporal']);
    }
    ?>
</body>
</html>