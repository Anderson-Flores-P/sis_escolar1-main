<?php
/**
 * Nombre del Archivo:dashboard.php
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

// Seguridad: Solo directores (rol = 2)
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 2) {
    header("Location: ../../public/index.php");
    exit();
}

$conexion = conectar();
$id_director = $_SESSION['usuario_id'];

// Obtener la institución del director
$institucion_director = consultar($conexion, "
    SELECT i.id_institucion, i.nombre_institucion
    FROM usuario u
    JOIN institucion i ON u.id_institucion = i.id_institucion
    WHERE u.id_usuario = ?
", [$id_director])[0];

// Contar deméritos pendientes de validación
$demeritos_pendientes_count = consultar($conexion, "
    SELECT COUNT(*) as total FROM demerito d
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE d.estado_validacion = 'Validado' AND d.estado_director IS NULL
    AND u.id_institucion = ?
", [$institucion_director['id_institucion']])[0]['total'];

// Estadísticas para la institución del director
$total_docentes = consultar($conexion, "
    SELECT COUNT(*) as total FROM usuario
    WHERE id_institucion = ? AND id_rol = 1
", [$institucion_director['id_institucion']])[0]['total'];

$total_estudiantes = consultar($conexion, "
    SELECT COUNT(*) as total FROM estudiante
    WHERE id_institucion = ?
", [$institucion_director['id_institucion']])[0]['total'];

$total_demeritos = consultar($conexion, "
    SELECT COUNT(*) as total FROM demerito d
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE u.id_institucion = ?
", [$institucion_director['id_institucion']])[0]['total'];

// Deméritos por grado/sección
$demeritos_por_grado = consultar($conexion, "
    SELECT e.grado, e.seccion, COUNT(d.id_demerito) as total_demeritos
    FROM estudiante e
    LEFT JOIN demerito d ON e.id_estudiante = d.id_estudiante
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE e.id_institucion = ? AND u.id_institucion = ?
    GROUP BY e.grado, e.seccion
    ORDER BY e.grado, e.seccion
", [$institucion_director['id_institucion'], $institucion_director['id_institucion']]);

// Deméritos recientes (validados por docentes, pendientes de validación del director)
$demeritos_pendientes = consultar($conexion, "
    SELECT d.id_demerito, e.nombre_completo as estudiante, i.descripcion as incidencia,
           d.fecha_registro, d.estado_validacion, u.nombre_completo as docente
    FROM demerito d
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE d.estado_validacion = 'Validado' AND d.estado_director IS NULL
    AND u.id_institucion = ?
    ORDER BY d.fecha_registro DESC
    LIMIT 5
", [$institucion_director['id_institucion']]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Panel Director</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
        .stat-card { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 20px; text-align: center; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 2.5rem; margin-bottom: 10px; }
        .badge-notification {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: #dc3545;
            color: white;
            border-radius: 10px;
            padding: 2px 6px;
            font-size: 12px;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar text-white">
        <div class="text-center mb-4">
            <h4 class="fw-bold">DIRECTOR</h4>
            <p class="text-muted"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
            <p class="text-muted"><small><?= htmlspecialchars($institucion_director['nombre_institucion']) ?></small></p>
        </div>
        <hr class="bg-light">
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Inicio</a>
            <a href="validar_demeritos.php" class="nav-link">
                <i class="fas fa-check-circle"></i> Validar Deméritos
                <?php if ($demeritos_pendientes_count > 0): ?>
                    <span class="badge-notification"><?= $demeritos_pendientes_count ?></span>
                <?php endif; ?>
            </a>
            <a href="reportes.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
            <a href="redenciones.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Redenciones</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Panel del Director - <?= htmlspecialchars($institucion_director['nombre_institucion']) ?></h1>

        <!-- Estadísticas -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon text-success"><i class="fas fa-chalkboard-teacher"></i></div>
                    <h3><?= $total_docentes ?></h3>
                    <p>Docentes</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon text-info"><i class="fas fa-user-graduate"></i></div>
                    <h3><?= $total_estudiantes ?></h3>
                    <p>Estudiantes</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <div class="stat-icon text-danger"><i class="fas fa-exclamation-triangle"></i></div>
                    <h3><?= $total_demeritos ?></h3>
                    <p>Deméritos Totales</p>
                </div>
            </div>
        </div>

        <!-- Deméritos por grado/sección -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-chart-bar me-2"></i> Deméritos por Grado/Sección
                    </div>
                    <div class="card-body">
                        <?php if (empty($demeritos_por_grado)): ?>
                            <div class="alert alert-info">No hay datos de deméritos por grado/sección.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Grado</th>
                                            <th>Sección</th>
                                            <th>Deméritos</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($demeritos_por_grado as $d): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($d['grado'] ?? 'N/A') ?></td>
                                            <td><?= htmlspecialchars($d['seccion'] ?? 'N/A') ?></td>
                                            <td><?= $d['total_demeritos'] ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Deméritos recientes -->
            <div class="col-md-6">
                <div class="card shadow">
                    <div class="card-header bg-warning text-dark">
                        <i class="fas fa-clock me-2"></i> Deméritos Pendientes de Validación
                    </div>
                    <div class="card-body">
                        <?php if (empty($demeritos_pendientes)): ?>
                            <div class="alert alert-info">No hay deméritos pendientes de validación.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Estudiante</th>
                                            <th>Incidencia</th>
                                            <th>Fecha</th>
                                            <th>Docente</th>
                                            <th>Acciones</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($demeritos_pendientes as $d): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($d['estudiante']) ?></td>
                                            <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                            <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y H:i') ?></td>
                                            <td><?= htmlspecialchars($d['docente']) ?></td>
                                            <td>
                                                <a href="validar_demeritos.php#demerito-<?= $d['id_demerito'] ?>" class="btn btn-sm btn-primary">
                                                    <i class="fas fa-eye"></i> Validar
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
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
