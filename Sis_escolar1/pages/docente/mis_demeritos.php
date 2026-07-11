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

// Obtener todos los deméritos del docente
$demeritos = consultar($conexion, "
    SELECT d.id_demerito, e.nombre_completo as estudiante, e.nie as nie_estudiante,
           i.descripcion as incidencia, d.fecha_registro, d.estado_validacion,
           d.lugar, d.descripcion as detalles
    FROM demerito d
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    WHERE d.id_docente = ?
    ORDER BY d.fecha_registro DESC
", [$id_docente]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Mis Deméritos</title>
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
        <h1 class="mb-4">Mis Deméritos Registrados</h1>

        <?php if (empty($demeritos)): ?>
            <div class="alert alert-info">
                No has registrado deméritos aún.
            </div>
        <?php else: ?>
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Estudiante</th>
                                    <th>NIE</th>
                                    <th>Incidencia</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['estudiante']) ?></td>
                                    <td><?= $d['nie_estudiante'] ?></td>
                                    <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                    <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y H:i') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $d['estado_validacion'] == 'Validado' ? 'success' : 'warning' ?>">
                                            <?= $d['estado_validacion'] ?>
                                        </span>
                                    </td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detalleModal<?= $d['id_demerito'] ?>">
                                            <i class="fas fa-eye"></i> Ver
                                        </button>
                                    </td>
                                </tr>

                                <!-- Modal para detalles -->
                                <div class="modal fade" id="detalleModal<?= $d['id_demerito'] ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title">Detalle del Demérito</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <p><strong>Estudiante:</strong> <?= htmlspecialchars($d['estudiante']) ?> (NIE: <?= $d['nie_estudiante'] ?>)</p>
                                                <p><strong>Incidencia:</strong> <?= htmlspecialchars($d['incidencia']) ?></p>
                                                <p><strong>Lugar:</strong> <?= htmlspecialchars($d['lugar']) ?></p>
                                                <p><strong>Fecha:</strong> <?= (new DateTime($d['fecha_registro']))->format('d/m/Y H:i') ?></p>
                                                <p><strong>Descripción:</strong></p>
                                                <div class="border p-2 bg-light"><?= nl2br(htmlspecialchars($d['detalles'])) ?></div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
