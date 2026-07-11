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
// Evitar caché
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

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

// Obtener estudiante seleccionado (si viene por parámetro)
$id_estudiante = $_GET['estudiante'] ?? null;

// Obtener estudiantes del docente
$estudiantes = consultar($conexion, "
    SELECT e.id_estudiante, e.nie, e.nombre_completo, e.grado, e.seccion
    FROM estudiante e
    JOIN institucion i ON e.id_institucion = i.id_institucion
    WHERE i.id_institucion IN (
        SELECT id_institucion FROM usuario WHERE id_usuario = ?
    )
    ORDER BY e.nombre_completo
", [$id_docente]);

// Obtener incidencias
$incidencias = consultar($conexion, "SELECT id_incidencia, descripcion FROM incidencia ORDER BY descripcion");

// Procesar registro de demérito
$mensaje = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_estudiante = $_POST['id_estudiante'];
    $id_incidencia = $_POST['id_incidencia'];
    $lugar = trim($_POST['lugar']);
    $descripcion = trim($_POST['descripcion']);
    $castigo = trim($_POST['castigo']);

    $sql = "INSERT INTO demerito (id_estudiante, id_incidencia, id_docente, lugar, descripcion, castigo, fecha_registro)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    if (ejecutar($conexion, $sql, [$id_estudiante, $id_incidencia, $id_docente, $lugar, $descripcion, $castigo])) {
        $mensaje = "Demérito registrado correctamente.";
    } else {
        $mensaje = "Error al registrar el demérito.";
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
        .required:after { content: " *"; color: red; }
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
            <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Inicio</a>
            <a href="registrar_demerito.php" class="nav-link"><i class="fas fa-plus-circle"></i> Registrar Demérito</a>
            <a href="mis_estudiantes.php" class="nav-link"><i class="fas fa-user-graduate"></i> Mis Estudiantes</a>
            <a href="mis_demeritos.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Mis Deméritos</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Registrar Demérito</h1>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= strpos($mensaje, 'correctamente') ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow">
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="required">Estudiante</label>
                            <select name="id_estudiante" class="form-select" required>
                                <option value="">-- Seleccionar estudiante --</option>
                                <?php foreach ($estudiantes as $e): ?>
                                    <option value="<?= $e['id_estudiante'] ?>" <?= ($id_estudiante == $e['id_estudiante']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($e['nombre_completo']) ?> (NIE: <?= $e['nie'] ?>, <?= $e['grado'] ? $e['grado'] . ($e['seccion'] ? "-" . $e['seccion'] : "") : "N/A" ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="required">Incidencia</label>
                            <select name="id_incidencia" class="form-select" required>
                                <option value="">-- Seleccionar incidencia --</option>
                                <?php foreach ($incidencias as $i): ?>
                                    <option value="<?= $i['id_incidencia'] ?>"><?= htmlspecialchars($i['descripcion']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="required">Lugar</label>
                        <input type="text" name="lugar" class="form-control" placeholder="Ej: Aula 5, Patio, Biblioteca" required>
                    </div>

                    <div class="mb-3">
                        <label class="required">Descripción</label>
                        <textarea name="descripcion" class="form-control" rows="3" placeholder="Describir la situación..." required></textarea>
                    </div>

                    <div class="mb-3">
                        <label>Castigo</label>
                        <input type="text" name="castigo" class="form-control" placeholder="Ej: Suspensión por 2 días, Llamado de atención, etc.">
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <button type="submit" class="btn btn-primary me-md-2">
                            <i class="fas fa-save me-1"></i> Registrar Demérito
                        </button>
                        <a href="dashboard.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times me-1"></i> Cancelar
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
