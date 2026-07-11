<?php
/**
 * Nombre del Archivo: detalle_estudiante.php
 *
 * Copyright (c) 2025 Anderson Steven Flores Pérez
 * Todos los derechos reservados.
 * * Este código está licenciado bajo la Licencia Creative Commons CC BY-NC-SA 4.0.
 * La licencia completa se encuentra en el archivo LICENSE.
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
$id_estudiante = $_GET['id'] ?? null;

if (!$id_estudiante) {
    header("Location: mis_estudiantes.php");
    exit();
}

// Obtener información del estudiante
$estudiante = consultar($conexion, "
    SELECT e.*, i.nombre_institucion
    FROM estudiante e
    JOIN institucion i ON e.id_institucion = i.id_institucion
    WHERE e.id_estudiante = ?
", [$id_estudiante]);

if (empty($estudiante)) {
    header("Location: mis_estudiantes.php");
    exit();
}

$estudiante = $estudiante[0];

// Obtener deméritos del estudiante
$demeritos = consultar($conexion, "
    SELECT d.id_demerito, i.descripcion as incidencia, d.fecha_registro,
           d.estado_validacion, d.lugar, d.descripcion as detalles, d.castigo
    FROM demerito d
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    WHERE d.id_estudiante = ? AND d.id_docente = ?
    ORDER BY d.fecha_registro DESC
", [$id_estudiante, $id_docente]);

// Procesar validación de deméritos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['validar_demerito'])) {
    $id_demerito = $_POST['id_demerito'];
    $sql = "UPDATE demerito SET estado_validacion = 'Validado' WHERE id_demerito = ?";
    if (ejecutar($conexion, $sql, [$id_demerito])) {
        header("Location: detalle_estudiante.php?id=$id_estudiante");
        exit();
    }
}

// Procesar actualización de castigo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_castigo'])) {
    $id_demerito = $_POST['id_demerito'];
    $castigo = trim($_POST['castigo']);
    $sql = "UPDATE demerito SET castigo = ? WHERE id_demerito = ?";
    if (ejecutar($conexion, $sql, [$castigo, $id_demerito])) {
        header("Location: detalle_estudiante.php?id=$id_estudiante");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Detalle Estudiante</title>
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
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h1>Detalle de Estudiante</h1>
            <a href="mis_estudiantes.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i> Volver
            </a>
        </div>

        <!-- Información del estudiante -->
        <div class="card mb-4 shadow">
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h5 class="card-title"><?= htmlspecialchars($estudiante['nombre_completo']) ?></h5>
                        <p class="card-text">
                            <strong>NIE:</strong> <?= $estudiante['nie'] ?><br>
                            <strong>Grado:</strong> <?= $estudiante['grado'] ? $estudiante['grado'] . ($estudiante['seccion'] ? " - " . $estudiante['seccion'] : "") : "N/A" ?><br>
                            <strong>Institución:</strong> <?= htmlspecialchars($estudiante['nombre_institucion']) ?>
                        </p>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="registrar_demerito.php?estudiante=<?= $estudiante['id_estudiante'] ?>" class="btn btn-danger">
                            <i class="fas fa-plus-circle me-1"></i> Registrar Nuevo Demérito
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Deméritos del estudiante -->
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <i class="fas fa-exclamation-triangle me-2"></i> Deméritos Registrados
            </div>
            <div class="card-body">
                <?php if (empty($demeritos)): ?>
                    <div class="alert alert-success">
                        Este estudiante no tiene deméritos registrados.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Incidencia</th>
                                    <th>Fecha</th>
                                    <th>Estado</th>
                                    <th>Castigo</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                    <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y H:i') ?></td>
                                    <td>
                                        <span class="badge bg-<?= $d['estado_validacion'] == 'Validado' ? 'success' : 'warning' ?>">
                                            <?= $d['estado_validacion'] ?>
                                        </span>
                                    </td>
                                    <td><?= !empty($d['castigo']) ? htmlspecialchars($d['castigo']) : 'Sin castigo' ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#detalleModal<?= $d['id_demerito'] ?>">
                                            <i class="fas fa-eye"></i> Ver
                                        </button>
                                        <?php if ($d['estado_validacion'] != 'Validado'): ?>
                                            <form method="post" style="display:inline" onsubmit="return confirm('¿Validar este demérito?')">
                                                <input type="hidden" name="id_demerito" value="<?= $d['id_demerito'] ?>">
                                                <input type="hidden" name="validar_demerito" value="1">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Validar
                                                </button>
                                            </form>
                                        <?php endif; ?>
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
                                                <p><strong>Incidencia:</strong> <?= htmlspecialchars($d['incidencia']) ?></p>
                                                <p><strong>Lugar:</strong> <?= htmlspecialchars($d['lugar']) ?></p>
                                                <p><strong>Fecha:</strong> <?= (new DateTime($d['fecha_registro']))->format('d/m/Y H:i') ?></p>
                                                <p><strong>Estado:</strong>
                                                    <span class="badge bg-<?= $d['estado_validacion'] == 'Validado' ? 'success' : 'warning' ?>">
                                                        <?= $d['estado_validacion'] ?>
                                                    </span>
                                                </p>
                                                <p><strong>Descripción:</strong></p>
                                                <div class="border p-2 bg-light"><?= nl2br(htmlspecialchars($d['detalles'])) ?></div>
                                                <p><strong>Castigo:</strong>
                                                    <?= !empty($d['castigo']) ? htmlspecialchars($d['castigo']) : 'Sin castigo' ?>
                                                </p>
                                                <?php if ($d['estado_validacion'] != 'Validado'): ?>
                                                <form method="post" class="mt-3">
                                                    <input type="hidden" name="id_demerito" value="<?= $d['id_demerito'] ?>">
                                                    <input type="hidden" name="actualizar_castigo" value="1">
                                                    <div class="input-group">
                                                        <input type="text" name="castigo" class="form-control" placeholder="Actualizar castigo..."
                                                               value="<?= htmlspecialchars($d['castigo'] ?? '') ?>">
                                                        <button type="submit" class="btn btn-primary">
                                                            <i class="fas fa-save"></i> Guardar
                                                        </button>
                                                    </div>
                                                </form>
                                                <?php endif; ?>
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
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
