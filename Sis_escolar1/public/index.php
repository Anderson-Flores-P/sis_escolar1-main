<?php
/**
 * Nombre del Archivo: index.php
 *
 ** Copyright (c) 2025 Anderson Steven Flores Pérez
 * Todos los derechos reservados.
 * * Este código está licenciado bajo la Licencia Creative Commons CC BY-NC-SA 4.0.
 * La licencia completa se encuentra en el archivo LICENSE.
 *
 * @author Anderson Steven Flores Pérez
 */
?>

<?php
// Evitar caché en el login
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

// public/index.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Rutas corregidas
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/db.php';

// Iniciar sesión
session_start();

// Redirigir si ya está autenticado
if (isset($_SESSION['usuario_id'])) {
    switch ($_SESSION['usuario_rol']) {
        case 1: // Docente
            header("Location: ../pages/docente/dashboard.php");
            break;
        case 2: // Director
            header("Location: ../pages/director/dashboard.php");
            break;
        case 3: // Administrador
            header("Location: ../pages/admin/dashboard.php");
            break;
        case 4: // Estudiante
            header("Location: ../pages/estudiante/index.php");
            break;
        default:
            header("Location: ../pages/admin/dashboard.php");
    }
    exit();
}

// Procesar login
// Procesar login
$error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo']);
    $contrasena = trim($_POST['contrasena']);
    $conexion = conectar();

    if (!$conexion) {
        $error = "No se pudo conectar a la base de datos.";
    } else {
        // Validar formato de correo para estudiantes
        $es_estudiante = strpos($correo, '@clases.edu.sv') !== false;

        // Buscar usuario
        $sql = "SELECT id_usuario, id_rol, nombre_completo FROM usuario WHERE correo = ? AND contrasena = ?";
        $usuario = consultar($conexion, $sql, [$correo, $contrasena]);

        if (!empty($usuario)) {
            // Verificar que los estudiantes tengan correo @clases.edu.sv
            if ($usuario[0]['id_rol'] == 4 && !$es_estudiante) {
                $error = "Los estudiantes deben usar un correo con terminación @clases.edu.sv";
            } else {
                $_SESSION['usuario_id'] = $usuario[0]['id_usuario'];
                $_SESSION['usuario_rol'] = $usuario[0]['id_rol'];
                $_SESSION['usuario_nombre'] = $usuario[0]['nombre_completo'];

                // Redirigir según el rol
                switch ($usuario[0]['id_rol']) {
                    case 1: // Docente
                        header("Location: ../pages/docente/dashboard.php");
                        break;
                    case 2: // Director
                        header("Location: ../pages/director/dashboard.php");
                        break;
                    case 3: // Administrador
                        header("Location: ../pages/admin/dashboard.php");
                        break;
                    case 4: // Estudiante
                        header("Location: ../pages/estudiante/dashboard.php");
                        break;
                    default:
                        header("Location: ../pages/admin/dashboard.php");
                }
                exit();
            }
        } else {
            $error = "Correo o contraseña incorrectos.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $NOMBRE_APP ?> - Iniciar Sesión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --color-primary: #0056b3;
            --color-secondary: #003366;
            --color-light: #f8f9fa;
            --color-dark: #212529;
            --color-success: #28a745;
            --color-danger: #dc3545;
        }

        body {
    background-image: url('images/fondo.png');
    background-size: cover; /* Para que cubra todo el fondo */
    background-position: center; /* Centrar la imagen */
    background-repeat: no-repeat; /* Evitar que se repita */
    background-attachment: fixed; /* Para que no se mueva al hacer scroll */
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
}


        .login-container {
            max-width: 500px;
            margin: 5rem auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .login-header {
            text-align: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .login-header h3 {
            color: var(--color-secondary);
            font-weight: 600;
        }

        .login-header img {
            max-width: 100px;
            margin-bottom: 1rem;
        }

        .form-control {
            border-radius: 5px;
            padding: 10px 15px;
            border: 1px solid #ced4da;
        }

        .form-control:focus {
            border-color: var(--color-primary);
            box-shadow: 0 0 0 0.25rem rgba(0, 86, 179, 0.25);
        }

        .btn-login {
            background-color: var(--color-primary);
            border-color: var(--color-primary);
            padding: 10px;
            font-weight: 500;
            border-radius: 5px;
        }

        .btn-login:hover {
            background-color: var(--color-secondary);
            border-color: var(--color-secondary);
        }

        .alert-danger {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: var(--color-danger);
        }

        .form-floating {
            margin-bottom: 1.5rem;
        }

        .form-floating > label {
            color: var(--color-dark);
        }

        .password-toggle {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: var(--color-primary);
        }

        .correo-info {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: -10px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-header">
                <h3><?= $NOMBRE_APP ?></h3>
                 <img src="images/logo.jpeg" alt="Escudo de El Salvador">
                <p>Sistema de Gestión Escolar</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?= $error ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-floating mb-3">
                    <input type="email" class="form-control" id="correo" name="correo" placeholder="Correo institucional" required>
                    <label for="correo">Correo institucional</label>
                    <div class="correo-info">
                        <br>
                        <i class="fas fa-info-circle me-1"></i>
                        
                        Los estudiantes deben usar correo con terminación <strong>@clases.edu.sv</strong>
                    </div>
                </div>

                <div class="form-floating mb-3 position-relative">
                    <input type="password" class="form-control" id="contrasena" name="contrasena" placeholder="Contraseña" required>
                    <label for="contrasena">Contraseña</label>
                    <i class="fas fa-eye password-toggle" id="togglePassword"></i>
                </div>

                <button type="submit" class="btn btn-login w-100">
                    <i class="fas fa-sign-in-alt me-2"></i> Iniciar Sesión
                </button>
            </form>

            <div class="mt-3 text-center">
                <small class="text-muted">
                    ¿Problemas para iniciar sesión? <a href="#" class="text-decoration-none">Contactar soporte</a>
                </small>
            </div>
        </div>
    </div>

    <script>
        // Mostrar/ocultar contraseña
        const togglePassword = document.querySelector('#togglePassword');
        const password = document.querySelector('#contrasena');

        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            this.classList.toggle('fa-eye-slash');
        });

        // Validación básica del formulario
        document.querySelector('form').addEventListener('submit', function(e) {
            const correo = document.querySelector('#correo').value;
            const contrasena = document.querySelector('#contrasena').value;

            if (!correo || !contrasena) {
                e.preventDefault();
                alert('Por favor, complete todos los campos.');
            }
        });
    </script>
</body>
</html>
