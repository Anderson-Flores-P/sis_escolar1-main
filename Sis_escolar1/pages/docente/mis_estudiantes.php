<?php
/**
 * Nombre del Archivo: mis_demeritos.php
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

// Obtener estudiantes del docente con sus deméritos
$estudiantes = consultar($conexion, "
    SELECT e.id_estudiante, e.nie, e.nombre_completo, e.grado, e.seccion,
           i.nombre_institucion,
           (SELECT COUNT(*) FROM demerito d WHERE d.id_estudiante = e.id_estudiante) as total_demeritos
    FROM estudiante e
    JOIN institucion i ON e.id_institucion = i.id_institucion
    WHERE i.id_institucion IN (
        SELECT id_institucion FROM usuario WHERE id_usuario = ?
    )
    ORDER BY e.nombre_completo
", [$id_docente]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Mis Estudiantes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; z-index: 1000; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
        .demerito-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            border-radius: 50%;
            padding: 3px 7px;
            font-size: 12px;
        }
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
        <h1 class="mb-4">Mis Estudiantes</h1>

        <!-- Barra de búsqueda -->
        <div class="card mb-4">
            <div class="card-body">
                <div class="input-group">
                    <input type="text" id="buscarEstudiante" class="form-control" placeholder="Buscar estudiante por nombre, NIE o grado...">
                    <button class="btn btn-primary" onclick="buscar()">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                </div>
            </div>
        </div>

        <?php if (empty($estudiantes)): ?>
            <div class="alert alert-warning">
                No tienes estudiantes asignados en tu institución.
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4" id="listaEstudiantes">
                <?php foreach ($estudiantes as $e): ?>
                <div class="col">
                    <div class="card h-100 position-relative">
                        <?php if ($e['total_demeritos'] > 0): ?>
                            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger demerito-badge">
                                <?= $e['total_demeritos'] ?>
                                <span class="visually-hidden">deméritos</span>
                            </span>
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title"><?= htmlspecialchars($e['nombre_completo']) ?></h5>
                            <p class="card-text">
                                <strong>NIE:</strong> <?= $e['nie'] ?><br>
                                <strong>Grado:</strong> <?= $e['grado'] ? $e['grado'] . ($e['seccion'] ? " - " . $e['seccion'] : "") : "N/A" ?><br>
                                <strong>Institución:</strong> <?= htmlspecialchars($e['nombre_institucion']) ?>
                            </p>
                        </div>
                        <div class="card-footer bg-transparent">
                            <div class="d-grid gap-2">
                                <a href="registrar_demerito.php?estudiante=<?= $e['id_estudiante'] ?>" class="btn btn-sm btn-danger">
                                    <i class="fas fa-plus-circle me-1"></i> Registrar Demérito
                                </a>
                                <?php if ($e['total_demeritos'] > 0): ?>
                                <a href="detalle_estudiante.php?id=<?= $e['id_estudiante'] ?>" class="btn btn-sm btn-info">
                                    <i class="fas fa-eye me-1"></i> Ver Deméritos (<?= $e['total_demeritos'] ?>)
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
    function buscar() {
        const input = document.getElementById('buscarEstudiante').value.toLowerCase();
        const estudiantes = document.querySelectorAll('.col');

        estudiantes.forEach(estudiante => {
            const nombre = estudiante.querySelector('.card-title').textContent.toLowerCase();
            const nie = estudiante.querySelector('.card-text strong:first-child').nextSibling.textContent.trim().toLowerCase();
            const grado = estudiante.querySelector('.card-text strong:nth-child(3)').nextSibling.textContent.trim().toLowerCase();

            if (nombre.includes(input) || nie.includes(input) || grado.includes(input)) {
                estudiante.style.display = '';
            } else {
                estudiante.style.display = 'none';
            }
        });
    }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
