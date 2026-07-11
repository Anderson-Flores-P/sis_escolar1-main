<?php
/**
 * Nombre del Archivo: registrar_demerito.php
 *
 * Copyright (c) 2025 Anderson Steven Flores Pérez
 * Todos los derechos reservados.
 * * Este código está licenciado bajo la Licencia Creative Commons CC BY-NC-SA 4.0.
 * La licencia completa se encuentra en el archivo LICENSE.
 *
 * @author Anderson Steven Flores Pérez
 */
?>

<?php
session_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';

// Seguridad: Solo docentes (rol = 1)
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 1) {
    header("Location: ../../public/index.php");
    exit();
}

$conexion = conectar();
$id_docente = $_SESSION['usuario_id'];

// Obtener estudiantes y incidencias
$estudiantes = consultar($conexion, "SELECT id_estudiante, nie, nombre_completo FROM estudiante");
$incidencias = consultar($conexion, "SELECT id_incidencia, descripcion FROM incidencia");

// Procesar registro de demérito
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_estudiante = $_POST['id_estudiante'];
    $id_incidencia = $_POST['id_incidencia'];
    $lugar = trim($_POST['lugar']);
    $descripcion = trim($_POST['descripcion']);

    $sql = "INSERT INTO demerito (id_estudiante, id_incidencia, id_docente, lugar, descripcion) VALUES (?, ?, ?, ?, ?)";
    $resultado = ejecutar($conexion, $sql, [$id_estudiante, $id_incidencia, $id_docente, $lugar, $descripcion]);

    if ($resultado) {
        $mensaje = "Demérito registrado correctamente.";
    } else {
        $error = "Error al registrar el demérito.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Registrar Demérito</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; z-index: 1000; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar text-white">
        <div class="text-center mb-4">
            <h4 class="fw-bold">DOCENTE</h4>
            <p class="text-muted"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
        </div>
        <hr class="bg-light">
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="registrar_demerito.php" class="nav-link active"><i class="fas fa-plus-circle"></i> Registrar Demérito</a>
            <a href="mis_estudiantes.php" class="nav-link"><i class="fas fa-user-graduate"></i> Mis Estudiantes</a>
            <hr class="bg-light">
            <a href="../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Registrar Demérito</h1>

        <?php if (isset($mensaje)): ?>
            <div class="alert alert-success"><?= $mensaje ?></div>
        <?php endif; ?>
        <?php if (isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label for="id_estudiante" class="form-label">Estudiante</label>
                        <select class="form-select" id="id_estudiante" name="id_estudiante" required>
                            <option value="">Seleccione un estudiante</option>
                            <?php foreach ($estudiantes as $estudiante): ?>
                                <option value="<?= $estudiante['id_estudiante'] ?>"><?= htmlspecialchars($estudiante['nombre_completo']) ?> (NIE: <?= $estudiante['nie'] ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="id_incidencia" class="form-label">Incidencia</label>
                        <select class="form-select" id="id_incidencia" name="id_incidencia" required>
                            <option value="">Seleccione una incidencia</option>
                            <?php foreach ($incidencias as $incidencia): ?>
                                <option value="<?= $incidencia['id_incidencia'] ?>"><?= htmlspecialchars($incidencia['descripcion']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="lugar" class="form-label">Lugar</label>
                        <input type="text" class="form-control" id="lugar" name="lugar" required>
                    </div>
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Registrar Demérito</button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
