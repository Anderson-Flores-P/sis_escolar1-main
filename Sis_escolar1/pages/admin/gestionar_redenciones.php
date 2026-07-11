<?php
/**
 * Nombre del Archivo: gestionar_redenciones.php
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

// Procesar aprobación/rechazo de redenciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['aprobar_redencion'])) {
        $id_redencion = $_POST['id_redencion'];
        $observaciones = trim($_POST['observaciones']);

        // Actualizar estado de la redención
        $sql = "UPDATE redencion SET estado = 'Aprobado', fecha_redencion = NOW(), observaciones = ?
                WHERE id_redencion = ?";
        if (ejecutar($conexion, $sql, [$observaciones, $id_redencion])) {
            // Actualizar estado del demérito
            $sql = "UPDATE demerito SET estado_redencion = 'Redimido'
                    WHERE id_demerito = (SELECT id_demerito FROM redencion WHERE id_redencion = ?)";
            ejecutar($conexion, $sql, [$id_redencion]);
            $mensaje = "Redención aprobada correctamente.";
        } else {
            $mensaje = "Error al aprobar la redención.";
        }
    }

    if (isset($_POST['rechazar_redencion'])) {
        $id_redencion = $_POST['id_redencion'];
        $observaciones = trim($_POST['observaciones']);

        // Actualizar estado de la redención
        $sql = "UPDATE redencion SET estado = 'Rechazado', observaciones = ?
                WHERE id_redencion = ?";
        if (ejecutar($conexion, $sql, [$observaciones, $id_redencion])) {
            $mensaje = "Redención rechazada correctamente.";
        } else {
            $mensaje = "Error al rechazar la redención.";
        }
    }
}

// Obtener redenciones
$redenciones = consultar($conexion, "
    SELECT r.id_redencion, r.id_demerito, e.nombre_completo as estudiante, e.nie,
           i.descripcion as incidencia,
           COALESCE(r.fecha_solicitud, r.fecha_redencion, NOW()) as fecha_solicitud,
           r.estado, r.observaciones,
           d.puntos, u.nombre_completo as docente, ins.nombre_institucion
    FROM redencion r
    JOIN demerito d ON r.id_demerito = d.id_demerito
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    JOIN institucion ins ON e.id_institucion = ins.id_institucion
    ORDER BY COALESCE(r.fecha_solicitud, r.fecha_redencion, NOW()) DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Gestionar Redenciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; }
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
            <h4 class="fw-bold">ADMINISTRADOR</h4>
            <p class="text-muted"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></p>
        </div>
        <hr class="bg-light">
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Dashboard</a>
            <a href="gestionar_usuarios.php" class="nav-link"><i class="fas fa-users"></i> Gestionar Usuarios</a>
            <a href="gestionar_estudiantes.php" class="nav-link"><i class="fas fa-user-graduate"></i> Gestionar Estudiantes</a>
            <a href="gestionar_redenciones.php" class="nav-link active"><i class="fas fa-exchange-alt"></i> Gestionar Redenciones</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Gestionar Redenciones</h1>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= strpos($mensaje, 'correctamente') ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <i class="fas fa-exchange-alt me-2"></i> Solicitudes de Redención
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
                                    <th>NIE</th>
                                    <th>Incidencia</th>
                                    <th>Puntos</th>
                                    <th>Fecha Solicitud</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($redenciones as $r): ?>
                                <tr>
                                    <td><?= htmlspecialchars($r['estudiante']) ?></td>
                                    <td><?= $r['nie'] ?></td>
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
                                        <?php if ($r['estado'] == 'Pendiente'): ?>
                                            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#aprobarModal<?= $r['id_redencion'] ?>">
                                                <i class="fas fa-check"></i> Aprobar
                                            </button>
                                            <button class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rechazarModal<?= $r['id_redencion'] ?>">
                                                <i class="fas fa-times"></i> Rechazar
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>

                                <!-- Modal para aprobar redención -->
                                <div class="modal fade" id="aprobarModal<?= $r['id_redencion'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Aprobar Redención</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Estudiante:</strong> <?= htmlspecialchars($r['estudiante']) ?> (NIE: <?= $r['nie'] ?>)</p>
                                                <p><strong>Incidencia:</strong> <?= htmlspecialchars($r['incidencia']) ?></p>
                                                <p><strong>Puntos:</strong> <?= $r['puntos'] ?></p>
                                                <p><strong>Fecha de solicitud:</strong> <?= (new DateTime($r['fecha_solicitud']))->format('d/m/Y H:i') ?></p>

                                                <form method="post">
                                                    <input type="hidden" name="aprobar_redencion" value="1">
                                                    <input type="hidden" name="id_redencion" value="<?= $r['id_redencion'] ?>">

                                                    <div class="mb-3">
                                                        <label>Observaciones (opcional)</label>
                                                        <textarea name="observaciones" class="form-control" rows="2" placeholder="Observaciones sobre la aprobación..."></textarea>
                                                    </div>

                                                    <div class="d-grid gap-2">
                                                        <button type="submit" class="btn btn-success">
                                                            <i class="fas fa-check me-1"></i> Aprobar Redención
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Modal para rechazar redención -->
                                <div class="modal fade" id="rechazarModal<?= $r['id_redencion'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Rechazar Redención</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Estudiante:</strong> <?= htmlspecialchars($r['estudiante']) ?> (NIE: <?= $r['nie'] ?>)</p>
                                                <p><strong>Incidencia:</strong> <?= htmlspecialchars($r['incidencia']) ?></p>
                                                <p><strong>Puntos:</strong> <?= $r['puntos'] ?></p>
                                                <p><strong>Fecha de solicitud:</strong> <?= (new DateTime($r['fecha_solicitud']))->format('d/m/Y H:i') ?></p>

                                                <form method="post">
                                                    <input type="hidden" name="rechazar_redencion" value="1">
                                                    <input type="hidden" name="id_redencion" value="<?= $r['id_redencion'] ?>">

                                                    <div class="mb-3">
                                                        <label class="required">Motivo del Rechazo</label>
                                                        <textarea name="observaciones" class="form-control" rows="3" placeholder="Explica por qué se rechaza esta solicitud..." required></textarea>
                                                    </div>

                                                    <div class="d-grid gap-2">
                                                        <button type="submit" class="btn btn-danger">
                                                            <i class="fas fa-times me-1"></i> Rechazar Redención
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
