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

// Seguridad: Solo estudiantes (rol = 4)
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 4) {
    header("Location: ../../public/index.php");
    exit();
}

$conexion = conectar();
$id_estudiante = $_SESSION['usuario_id'];

// Obtener información del estudiante
$estudiante = consultar($conexion, "
    SELECT e.*, i.nombre_institucion,
           (SELECT COUNT(*) FROM demerito d WHERE d.id_estudiante = e.id_estudiante) as total_demeritos,
           (SELECT COALESCE(SUM(puntos), 0) FROM demerito d WHERE d.id_estudiante = e.id_estudiante) as total_puntos
    FROM estudiante e
    JOIN institucion i ON e.id_institucion = i.id_institucion
    WHERE e.id_estudiante = ?
", [$id_estudiante])[0];

// Obtener deméritos del estudiante (solo los últimos 5)
$demeritos = consultar($conexion, "
    SELECT d.id_demerito, i.descripcion as incidencia, d.fecha_registro,
           u.nombre_completo as docente, d.puntos, d.estado_validacion, d.estado_redencion,
           d.lugar, d.descripcion as detalles
    FROM demerito d
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE d.id_estudiante = ?
    ORDER BY d.fecha_registro DESC
    LIMIT 5
", [$id_estudiante]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $NOMBRE_APP ?> - Dashboard Estudiante</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; z-index: 1000; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
        .stat-card { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 20px; text-align: center; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 2.5rem; margin-bottom: 10px; }
        .badge-custom { font-size: 1rem; padding: 8px 15px; }
        .user-profile { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 20px; margin-bottom: 20px; text-align: center; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar text-white">
        <div class="text-center mb-4">
            <h4 class="fw-bold">ESTUDIANTE</h4>
            <p class="text-muted"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
        </div>
        <hr class="bg-light">
        <nav class="nav flex-column">
            <a href="index.php" class="nav-link active"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
            <a href="mis_demeritos.php" class="nav-link"><i class="fas fa-list me-2"></i> Mis Deméritos</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Dashboard Estudiante</h1>

        <div class="row g-4">
            <!-- Perfil del estudiante -->
            <div class="col-md-4">
                <div class="user-profile">
                    <div class="mb-3">
                        <i class="fas fa-user-graduate fa-3x text-primary"></i>
                    </div>
                    <h4><?= htmlspecialchars($estudiante['nombre_completo']) ?></h4>
                    <div class="mt-3">
                        <p><strong>NIE:</strong> <?= $estudiante['nie'] ?></p>
                        <p><strong>Grado:</strong> <?= $estudiante['grado'] ? $estudiante['grado'] . ($estudiante['seccion'] ? " - " . $estudiante['seccion'] : "") : "N/A" ?></p>
                        <p><strong>Institución:</strong> <?= htmlspecialchars($estudiante['nombre_institucion']) ?></p>
                    </div>
                </div>

                <!-- Estadísticas -->
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon text-primary">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <h3><?= $estudiante['total_demeritos'] ?></h3>
                            <p>Deméritos Totales</p>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-card">
                            <div class="stat-icon text-warning">
                                <i class="fas fa-coins"></i>
                            </div>
                            <h3><?= $estudiante['total_puntos'] ?></h3>
                            <p>Puntos Acumulados</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Contenido principal -->
            <div class="col-md-8">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-exclamation-triangle me-2"></i> Deméritos Recientes
                    </div>
                    <div class="card-body">
                        <?php if (empty($demeritos)): ?>
                            <div class="alert alert-success">No tienes deméritos registrados.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Fecha</th>
                                            <th>Incidencia</th>
                                            <th>Docente</th>
                                            <th>Puntos</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($demeritos as $d): ?>
                                        <tr>
                                            <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y') ?></td>
                                            <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                            <td><?= htmlspecialchars($d['docente']) ?></td>
                                            <td><span class="badge bg-warning"><?= $d['puntos'] ?></span></td>
                                            <td>
                                                <?php if ($d['estado_redencion'] == 'Redimido'): ?>
                                                    <span class="badge bg-success">Redimido</span>
                                                <?php elseif ($d['estado_validacion'] == 'Validado'): ?>
                                                    <span class="badge bg-danger">Activo</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Pendiente</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                                <a href="mis_demeritos.php" class="btn btn-sm btn-outline-primary mt-2">Ver todos</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <footer class="mt-4 py-3 bg-dark text-white text-center">
        <small><?= $NOMBRE_APP ?> - Sistema de Gestión Escolar © 2025</small>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
