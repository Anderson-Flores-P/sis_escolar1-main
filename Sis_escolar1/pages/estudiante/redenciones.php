<?php
/**
 * Nombre del Archivo: redenciones.php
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

// Seguridad: Solo administradores (rol = 3)
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 3) {
    header("Location: ../../public/index.php");
    exit();
}

$conexion = conectar();
$mensaje = "";

// Procesar solicitud de redención (simplificado para administrador)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['solicitar_redencion'])) {
    $id_demerito = $_POST['id_demerito'];
    $observaciones = trim($_POST['observaciones']);

    // Solo actualizamos el estado para simplificar
    $sql = "UPDATE redencion SET estado = 'Pendiente', observaciones = ? WHERE id_redencion = ?";
    if (ejecutar($conexion, $sql, [$observaciones, $id_demerito])) {
        $mensaje = "Solicitud de redención actualizada correctamente.";
    } else {
        $mensaje = "Error al actualizar la solicitud de redención.";
    }
}

// Obtener todas las redenciones (para administrador)
$redenciones = consultar($conexion, "
    SELECT r.id_redencion, r.id_demerito, i.descripcion as incidencia,
           r.fecha_solicitud, r.fecha_redencion, r.estado, r.observaciones,
           d.puntos, u.nombre_completo as docente, e.nombre_completo as estudiante,
           ins.nombre_institucion
    FROM redencion r
    JOIN demerito d ON r.id_demerito = d.id_demerito
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN institucion ins ON e.id_institucion = ins.id_institucion
    ORDER BY r.fecha_solicitud DESC
");

// Obtener deméritos para redención (para administrador)
$demeritos = consultar($conexion, "
    SELECT d.id_demerito, i.descripcion as incidencia, d.fecha_registro, d.puntos,
           e.nombre_completo as estudiante, ins.nombre_institucion
    FROM demerito d
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN institucion ins ON e.id_institucion = ins.id_institucion
    WHERE d.estado_validacion = 'Validado' AND d.estado_redencion IS NULL
    ORDER BY d.fecha_registro DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $NOMBRE_APP ?> - Gestionar Redenciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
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
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar text-white">
        <div class="text-center mb-4">
            <h4 class="fw-bold">ADMINISTRADOR</h4>
            <p class="text-muted"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
        </div>
        <hr class="bg-light">
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="gestionar_usuarios.php" class="nav-link"><i class="fas fa-users"></i> Gestionar Usuarios</a>
            <a href="gestionar_estudiantes.php" class="nav-link"><i class="fas fa-user-graduate"></i> Gestionar Estudiantes</a>
            <a href="gestionar_redenciones.php" class="nav-link active"><i class="fas fa-exchange-alt"></i> Gestionar Redenciones</a>
            <a href="incidencias.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Incidencias</a>
            <a href="reportes.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4"><i class="fas fa-exchange-alt me-2"></i> Gestionar Redenciones</h1>

        <?php if (isset($mensaje)): ?>
            <div class="alert alert-<?= strpos($mensaje, 'correctamente') ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header bg-primary text-white">
                <i class="fas fa-exchange-alt me-2"></i> Deméritos para Redención
            </div>
            <div class="card-body">
                <?php if (empty($demeritos)): ?>
                    <div class="alert alert-info">
                        No hay deméritos disponibles para redención.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Institución</th>
                                    <th>Incidencia</th>
                                    <th>Puntos</th>
                                    <th>Fecha</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['estudiante']) ?></td>
                                    <td><?= htmlspecialchars($d['nombre_institucion']) ?></td>
                                    <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                    <td><span class="badge bg-warning"><?= $d['puntos'] ?></span></td>
                                    <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y') ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#solicitarModal<?= $d['id_demerito'] ?>">
                                            <i class="fas fa-paper-plane me-1"></i> Gestionar
                                        </button>
                                    </td>
                                </tr>
                                <!-- Modal para gestionar redención -->
                                <div class="modal fade" id="solicitarModal<?= $d['id_demerito'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Gestionar Redención</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Estudiante:</strong> <?= htmlspecialchars($d['estudiante']) ?></p>
                                                <p><strong>Institución:</strong> <?= htmlspecialchars($d['nombre_institucion']) ?></p>
                                                <p><strong>Incidencia:</strong> <?= htmlspecialchars($d['incidencia']) ?></p>
                                                <p><strong>Fecha:</strong> <?= (new DateTime($d['fecha_registro']))->format('d/m/Y') ?></p>
                                                <p><strong>Puntos:</strong> <?= $d['puntos'] ?></p>
                                                <form method="post">
                                                    <input type="hidden" name="solicitar_redencion" value="1">
                                                    <input type="hidden" name="id_demerito" value="<?= $d['id_demerito'] ?>">
                                                    <div class="mb-3">
                                                        <label>Observaciones (opcional)</label>
                                                        <textarea name="observaciones" class="form-control" rows="3" placeholder="Observaciones sobre la redención..."></textarea>
                                                    </div>
                                                    <div class="d-grid gap-2">
                                                        <button type="submit" class="btn btn-success">
                                                            <i class="fas fa-save me-1"></i> Guardar Cambios
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-info text-white">
                <i class="fas fa-history me-2"></i> Historial de Redenciones
            </div>
            <div class="card-body">
                <?php if (empty($redenciones)): ?>
                    <div class="alert alert-info">
                        No hay solicitudes de redención registradas.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Estudiante</th>
                                    <th>Institución</th>
                                    <th>Incidencia</th>
                                    <th>Puntos</th>
                                    <th>Fecha Solicitud</th>
                                    <th>Estado</th>
                                    <th>Fecha Redención</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($redenciones as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['estudiante']) ?></td>
                                    <td><?= htmlspecialchars($r['nombre_institucion']) ?></td>
                                    <td><?= htmlspecialchars($r['incidencia']) ?></td>
                                    <td><span class="badge bg-warning"><?= $r['puntos'] ?></span></td>
                                    <td><?= (new DateTime($r['fecha_solicitud']))->format('d/m/Y H:i') ?></td>
                                    <td>
                                        <span class="badge bg-<?=
                                            $r['estado'] == 'Aprobado' ? 'success' :
                                            ($r['estado'] == 'Rechazado' ? 'danger' : 'secondary')
                                        ?>">
                                            <?= $r['estado'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= $r['fecha_redencion'] ? (new DateTime($r['fecha_redencion']))->format('d/m/Y') : 'Pendiente' ?>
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

    <footer class="mt-4 py-3 bg-dark text-white text-center">
        <small><?= $NOMBRE_APP ?> - Sistema de Gestión Escolar © 2025</small>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
