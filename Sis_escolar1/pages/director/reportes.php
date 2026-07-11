<?php
/**
 * Nombre del Archivo: reportes.php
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

// Filtros de fecha
$fecha_inicio = $_GET['fecha_inicio'] ?? null;
$fecha_fin = $_GET['fecha_fin'] ?? null;

$filtro_fecha = "";
if ($fecha_inicio && $fecha_fin) {
    $filtro_fecha = " AND d.fecha_registro BETWEEN '$fecha_inicio' AND '$fecha_fin'";
} elseif ($fecha_inicio) {
    $filtro_fecha = " AND d.fecha_registro >= '$fecha_inicio'";
} elseif ($fecha_fin) {
    $filtro_fecha = " AND d.fecha_registro <= '$fecha_fin'";
}

// Reportes para su institución
$reporte_docentes = consultar($conexion, "
    SELECT u.nombre_completo as docente,
           COUNT(d.id_demerito) as total_demeritos,
           SUM(CASE WHEN d.estado_validacion = 'Validado' THEN 1 ELSE 0 END) as validados_docente,
           SUM(CASE WHEN d.estado_director = 'Validado' THEN 1 ELSE 0 END) as validados_director
    FROM usuario u
    LEFT JOIN demerito d ON u.id_usuario = d.id_docente
    WHERE u.id_institucion = ? AND u.id_rol = 1 $filtro_fecha
    GROUP BY u.nombre_completo
    ORDER BY total_demeritos DESC
", [$institucion_director['id_institucion']]);

$reporte_estudiantes = consultar($conexion, "
    SELECT e.nombre_completo as estudiante, e.nie, e.grado, e.seccion,
           COUNT(d.id_demerito) as total_demeritos,
           SUM(CASE WHEN d.estado_validacion = 'Validado' THEN 1 ELSE 0 END) as validados_docente,
           SUM(CASE WHEN d.estado_director = 'Validado' THEN 1 ELSE 0 END) as validados_director
    FROM estudiante e
    LEFT JOIN demerito d ON e.id_estudiante = d.id_estudiante
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE e.id_institucion = ? AND u.id_institucion = ? $filtro_fecha
    GROUP BY e.nombre_completo, e.nie, e.grado, e.seccion
    ORDER BY total_demeritos DESC
    LIMIT 10
", [$institucion_director['id_institucion'], $institucion_director['id_institucion']]);

$reporte_incidencias = consultar($conexion, "
    SELECT i.descripcion as incidencia,
           COUNT(d.id_demerito) as total_demeritos,
           SUM(CASE WHEN d.estado_validacion = 'Validado' THEN 1 ELSE 0 END) as validados_docente,
           SUM(CASE WHEN d.estado_director = 'Validado' THEN 1 ELSE 0 END) as validados_director
    FROM incidencia i
    LEFT JOIN demerito d ON i.id_incidencia = d.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE u.id_institucion = ? $filtro_fecha
    GROUP BY i.descripcion
    ORDER BY total_demeritos DESC
", [$institucion_director['id_institucion']]);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            <a href="reportes.php" class="nav-link active"><i class="fas fa-chart-bar"></i> Reportes</a>
            <a href="redenciones.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Redenciones</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Reportes - <?= htmlspecialchars($institucion_director['nombre_institucion']) ?></h1>

        <!-- Filtro de fechas -->
        <div class="card mb-4">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label>Fecha Inicio</label>
                        <input type="date" name="fecha_inicio" class="form-control" value="<?= $fecha_inicio ?>">
                    </div>
                    <div class="col-md-4">
                        <label>Fecha Fin</label>
                        <input type="date" name="fecha_fin" class="form-control" value="<?= $fecha_fin ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filtrar
                        </button>
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <a href="reportes.php" class="btn btn-outline-secondary">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reportes por docente -->
        <div class="card mb-4 shadow">
            <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-chalkboard-teacher me-2"></i> Deméritos por Docente
                </div>
                <div>
                    <a href="exportar_excel.php?tipo=docentes&institucion=<?= $institucion_director['id_institucion'] ?>&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel"></i> Exportar a Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Docente</th>
                                <th>Deméritos</th>
                                <th>Validados por Docente</th>
                                <th>Validados por Director</th>
                                <th>% Validados</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reporte_docentes as $r):
                                $porcentaje = $r['total_demeritos'] > 0 ? round(($r['validados_director'] / $r['total_demeritos']) * 100) : 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($r['docente']) ?></td>
                                <td><?= $r['total_demeritos'] ?></td>
                                <td><?= $r['validados_docente'] ?></td>
                                <td><?= $r['validados_director'] ?></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-success" role="progressbar"
                                             style="width: <?= $porcentaje ?>%;"
                                             aria-valuenow="<?= $porcentaje ?>" aria-valuemin="0" aria-valuemax="100">
                                            <?= $porcentaje ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Gráfico de deméritos por incidencia -->
        <div class="card mb-4">
            <div class="card-body">
                <canvas id="graficoDemeritos" height="100"></canvas>
            </div>
        </div>

        <!-- Reportes por estudiante -->
        <div class="card mb-4 shadow">
            <div class="card-header bg-danger text-white d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-user-graduate me-2"></i> Estudiantes con más Deméritos
                </div>
                <div>
                    <a href="exportar_excel.php?tipo=estudiantes&institucion=<?= $institucion_director['id_institucion'] ?>&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel"></i> Exportar a Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>NIE</th>
                                <th>Grado/Sección</th>
                                <th>Deméritos</th>
                                <th>Validados por Docente</th>
                                <th>Validados por Director</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reporte_estudiantes as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars($r['estudiante']) ?></td>
                                <td><?= $r['nie'] ?></td>
                                <td><?= $r['grado'] ? $r['grado'] . ($r['seccion'] ? " - " . $r['seccion'] : "") : "N/A" ?></td>
                                <td><?= $r['total_demeritos'] ?></td>
                                <td><?= $r['validados_docente'] ?></td>
                                <td><?= $r['validados_director'] ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Reportes por incidencia -->
        <div class="card shadow">
            <div class="card-header bg-warning text-dark d-flex justify-content-between align-items-center">
                <div>
                    <i class="fas fa-list me-2"></i> Deméritos por Tipo de Incidencia
                </div>
                <div>
                    <a href="exportar_excel.php?tipo=incidencias&institucion=<?= $institucion_director['id_institucion'] ?>&fecha_inicio=<?= $fecha_inicio ?>&fecha_fin=<?= $fecha_fin ?>" class="btn btn-sm btn-success">
                        <i class="fas fa-file-excel"></i> Exportar a Excel
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Incidencia</th>
                                <th>Deméritos</th>
                                <th>Validados por Docente</th>
                                <th>Validados por Director</th>
                                <th>% Validados</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reporte_incidencias as $r):
                                $porcentaje = $r['total_demeritos'] > 0 ? round(($r['validados_director'] / $r['total_demeritos']) * 100) : 0;
                            ?>
                            <tr>
                                <td><?= htmlspecialchars($r['incidencia']) ?></td>
                                <td><?= $r['total_demeritos'] ?></td>
                                <td><?= $r['validados_docente'] ?></td>
                                <td><?= $r['validados_director'] ?></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-warning" role="progressbar"
                                             style="width: <?= $porcentaje ?>%;"
                                             aria-valuenow="<?= $porcentaje ?>" aria-valuemin="0" aria-valuemax="100">
                                            <?= $porcentaje ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Datos para el gráfico de incidencias
        const labels = <?= json_encode(array_column($reporte_incidencias, 'incidencia')) ?>;
        const data = {
            labels: labels,
            datasets: [{
                label: 'Deméritos por Incidencia',
                data: <?= json_encode(array_column($reporte_incidencias, 'total_demeritos')) ?>,
                backgroundColor: [
                    'rgba(255, 99, 132, 0.7)',
                    'rgba(54, 162, 235, 0.7)',
                    'rgba(255, 206, 86, 0.7)',
                    'rgba(75, 192, 192, 0.7)',
                    'rgba(153, 102, 255, 0.7)',
                    'rgba(255, 159, 64, 0.7)'
                ],
                borderColor: [
                    'rgba(255, 99, 132, 1)',
                    'rgba(54, 162, 235, 1)',
                    'rgba(255, 206, 86, 1)',
                    'rgba(75, 192, 192, 1)',
                    'rgba(153, 102, 255, 1)',
                    'rgba(255, 159, 64, 1)'
                ],
                borderWidth: 1
            }]
        };

        // Configuración del gráfico
        const config = {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Deméritos por Tipo de Incidencia'
                    }
                }
            }
        };

        // Crear el gráfico
        const graficoDemeritos = new Chart(
            document.getElementById('graficoDemeritos'),
            config
        );
    });
    </script>
</body>
</html>
