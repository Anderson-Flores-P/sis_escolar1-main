<?php
/**
 * Nombre del Archivo: incidencias.php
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

// Listado de deméritos con detalles
$demeritos = consultar($conexion, "
    SELECT d.id_demerito, e.nombre_completo as estudiante, i.descripcion as incidencia,
           d.fecha_registro, d.estado_validacion, u.nombre_completo as docente,
           ins.nombre_institucion
    FROM demerito d
    JOIN estudiante e ON d.id_estudiante = e.id_estudiante
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    JOIN institucion ins ON e.id_institucion = ins.id_institucion
    ORDER BY d.fecha_registro DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Deméritos Registrados</title>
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
            <a href="incidencias.php" class="nav-link active"><i class="fas fa-exclamation-triangle"></i> Deméritos</a>
            <a href="reportes.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h2 class="mb-4">Deméritos Registrados</h2>

        <div class="card">
            <div class="card-body">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Estudiante</th>
                            <th>Institución</th>
                            <th>Incidencia</th>
                            <th>Docente</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($demeritos as $d): ?>
                        <tr>
                            <td><?= $d['id_demerito'] ?></td>
                            <td><?= htmlspecialchars($d['estudiante']) ?></td>
                            <td><?= htmlspecialchars($d['nombre_institucion']) ?></td>
                            <td><?= htmlspecialchars($d['incidencia']) ?></td>
                            <td><?= htmlspecialchars($d['docente']) ?></td>
                            <td><?= $d['fecha_registro'] ?></td>
                            <td><?= $d['estado_validacion'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
