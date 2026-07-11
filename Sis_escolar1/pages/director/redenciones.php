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

// Procesar redención de deméritos
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['redimir_demerito'])) {
    $id_demerito = $_POST['id_demerito'];
    $sql = "UPDATE demerito SET estado_redencion = 'Redimido', fecha_redencion = NOW() WHERE id_demerito = ?";
    if (ejecutar($conexion, $sql, [$id_demerito])) {
        $mensaje = "Demérito redimido correctamente.";
    } else {
        $mensaje = "Error al redimir el demérito.";
    }
}

// Obtener deméritos validados (para redención, solo de su institución)
$demeritos_validados = consultar($conexion, "
    SELECT d.id_demerito, e.nombre_completo as estudiante, e.nie as nie_estudiante,
           i.descripcion as incidencia, d.fecha_registro, d.castigo,
           u.nombre_completo as docente, ins.nombre_institucion,
           d.estado_redencion, d.fecha_redencion
    FROM demerito d
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    JOIN institucion ins ON u.id_institucion = ins.id_institucion
    WHERE d.estado_validacion = 'Validado' AND d.estado_director = 'Validado'
    AND ins.id_institucion = ?
    ORDER BY d.fecha_registro DESC
", [$institucion_director['id_institucion']]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Redenciones</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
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
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home"></i> Inicio</a>
            <a href="validar_demeritos.php" class="nav-link"><i class="fas fa-check-circle"></i> Validar Deméritos</a>
            <a href="reportes.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
            <a href="redenciones.php" class="nav-link active"><i class="fas fa-exchange-alt"></i> Redenciones</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Gestión de Redenciones - <?= htmlspecialchars($institucion_director['nombre_institucion']) ?></h1>

        <?php if (isset($mensaje)): ?>
            <div class="alert alert-<?= strpos($mensaje, 'correctamente') ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if (empty($demeritos_validados)): ?>
            <div class="alert alert-info">
                No hay deméritos validados para redimir en tu institución.
            </div>
        <?php else: ?>
            <div class="card shadow">
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Estudiante</th>
                                    <th>NIE</th>
                                    <th>Docente</th>
                                    <th>Incidencia</th>
                                    <th>Fecha</th>
                                    <th>Castigo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos_validados as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['estudiante']) ?></td>
                                    <td><?= $d['nie_estudiante'] ?></td>
                                    <td><?= htmlspecialchars($d['docente']) ?></td>
                                    <td><?= htmlspecialchars($d['incidencia']) ?></td>
                                    <td><?= (new DateTime($d['fecha_registro']))->format('d/m/Y') ?></td>
                                    <td><?= !empty($d['castigo']) ? htmlspecialchars($d['castigo']) : 'Sin castigo' ?></td>
                                    <td>
                                        <span class="badge bg-<?= $d['estado_redencion'] == 'Redimido' ? 'success' : 'secondary' ?>">
                                            <?= $d['estado_redencion'] ?? 'Pendiente' ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($d['estado_redencion'] != 'Redimido'): ?>
                                        <form method="post" onsubmit="return confirm('¿Redimir este demérito?')">
                                            <input type="hidden" name="id_demerito" value="<?= $d['id_demerito'] ?>">
                                            <input type="hidden" name="redimir_demerito" value="1">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fas fa-exchange-alt"></i> Redimir
                                            </button>
                                        </form>
                                        <?php else: ?>
                                            <span class="text-success">Redimido el <?= (new DateTime($d['fecha_redencion']))->format('d/m/Y') ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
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
