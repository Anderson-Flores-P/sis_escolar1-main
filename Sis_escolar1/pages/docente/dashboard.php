<?php
/**
 * Nombre del Archivo: dashboard.php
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

// Estadísticas para el docente
$total_demeritos = consultar($conexion, "
    SELECT COUNT(*) as total FROM demerito WHERE id_docente = ?
", [$id_docente])[0]['total'];

$demeritos_validados = consultar($conexion, "
    SELECT COUNT(*) as total FROM demerito
    WHERE id_docente = ? AND estado_validacion = 'Validado'
", [$id_docente])[0]['total'];

$demeritos_pendientes = consultar($conexion, "
    SELECT COUNT(*) as total FROM demerito
    WHERE id_docente = ? AND estado_validacion = 'Pendiente'
", [$id_docente])[0]['total'];

$demeritos_recientes = consultar($conexion, "
    SELECT d.id_demerito, e.nombre_completo as estudiante, i.descripcion as incidencia,
           d.fecha_registro, d.estado_validacion, d.id_demerito, d.castigo
    FROM demerito d
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    WHERE d.id_docente = ?
    ORDER BY d.fecha_registro DESC
    LIMIT 5
", [$id_docente]);

// Listado de estudiantes del docente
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
    <title><?= $NOMBRE_APP ?> - Panel Docente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; z-index: 1000; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
        .stat-card { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 20px; text-align: center; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 2.5rem; margin-bottom: 10px; }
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
        <h1 class="mb-4">Panel Docente</h1>

        <!-- Estadísticas -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon text-danger"><i class="fas fa-exclamation-triangle"></i></div>
                    <h3><?= $total_demeritos ?></h3>
                    <p>Deméritos Registrados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon text-success"><i class="fas fa-check-circle"></i></div>
                    <h3><?= $demeritos_validados ?></h3>
                    <p>Deméritos Validados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon text-warning"><i class="fas fa-clock"></i></div>
                    <h3><?= $demeritos_pendientes ?></h3>
                    <p>Deméritos Pendientes</p>
                </div>
            </div>
        </div>

        <!-- Deméritos recientes -->
        <div class="card mb-4 shadow">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-clock me-2"></i> Deméritos Recientes
            </div>
            <div class="card-body">
                <?php if (empty($demeritos_recientes)): ?>
                    <div class="alert alert-info">No hay deméritos registrados recientemente.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Incidencia</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th>Castigo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos_recientes as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['estudiante']) ?></td>
                                    <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                    <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y H:i') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $d['estado_validacion'] == 'Validado' ? 'success' : 'warning' ?>">
                                            <?= $d['estado_validacion'] ?>
                                        </span>
                                    </td>
                                    <td><?= !empty($d['castigo']) ? htmlspecialchars($d['castigo']) : 'Sin castigo' ?></td>
                                    <td>
                                        <a href="detalle_estudiante.php?id=<?= $d['id_demerito'] ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye"></i> Ver
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Estudiantes con más deméritos -->
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <i class="fas fa-users me-2"></i> Estudiantes con Deméritos
            </div>
            <div class="card-body">
                <?php if (empty($estudiantes)): ?>
                    <div class="alert alert-warning">No tienes estudiantes asignados.</div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>NIE</th>
                                    <th>Nombre Completo</th>
                                    <th>Grado/Sección</th>
                                    <th>Deméritos</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($estudiantes as $e): ?>
                                <tr>
                                    <td><?= $e['nie'] ?></td>
                                    <td><?= htmlspecialchars($e['nombre_completo']) ?></td>
                                    <td><?= $e['grado'] ? $e['grado'] . ($e['seccion'] ? " - " . $e['seccion'] : "") : "N/A" ?></td>
                                    <td>
                                        <span class="badge bg-<?= $e['total_demeritos'] > 0 ? 'danger' : 'secondary' ?>">
                                            <?= $e['total_demeritos'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="registrar_demerito.php?estudiante=<?= $e['id_estudiante'] ?>" class="btn btn-sm btn-danger">
                                            <i class="fas fa-plus-circle me-1"></i> Registrar
                                        </a>
                                        <?php if ($e['total_demeritos'] > 0): ?>
                                        <a href="detalle_estudiante.php?id=<?= $e['id_estudiante'] ?>" class="btn btn-sm btn-info">
                                            <i class="fas fa-eye me-1"></i> Ver (<?= $e['total_demeritos'] ?>)
                                        </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
