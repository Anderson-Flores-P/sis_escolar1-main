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
session_start();
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';

// Seguridad: Solo administradores (rol = 3)
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 3) {
    header("Location: ../../public/index.php");
    exit();
}

$conexion = conectar();

// Estadísticas para reportes
$total_demeritos = consultar($conexion, "SELECT COUNT(*) as total FROM demerito")[0]['total'];
$demeritos_por_institucion = consultar($conexion, "
    SELECT i.nombre_institucion, COUNT(d.id_demerito) as total
    FROM demerito d
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN institucion i ON e.id_institucion = i.id_institucion
    GROUP BY i.nombre_institucion
    ORDER BY total DESC
");
$demeritos_por_incidencia = consultar($conexion, "
    SELECT i.descripcion, COUNT(d.id_demerito) as total
    FROM demerito d
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    GROUP BY i.descripcion
    ORDER BY total DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Reportes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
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
            <a href="incidencias.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Deméritos</a>
            <a href="reportes.php" class="nav-link active"><i class="fas fa-chart-bar"></i> Reportes</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h2 class="mb-4">Reportes del Sistema</h2>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">Deméritos por Institución</div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr><th>Institución</th><th>Total</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos_por_institucion as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['nombre_institucion']) ?></td>
                                    <td><?= $d['total'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">Deméritos por Tipo de Incidencia</div>
                    <div class="card-body">
                        <table class="table">
                            <thead>
                                <tr><th>Incidencia</th><th>Total</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($demeritos_por_incidencia as $d): ?>
                                <tr>
                                    <td><?= htmlspecialchars($d['descripcion']) ?></td>
                                    <td><?= $d['total'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
