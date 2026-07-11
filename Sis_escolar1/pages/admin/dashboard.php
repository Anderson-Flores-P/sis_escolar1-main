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
// Evitar caché en las páginas protegidas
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

// Estadísticas rápidas
$total_usuarios = consultar($conexion, "SELECT COUNT(*) as total FROM usuario")[0]['total'];
$total_docentes = consultar($conexion, "SELECT COUNT(*) as total FROM usuario WHERE id_rol = 1")[0]['total'];
$total_directores = consultar($conexion, "SELECT COUNT(*) as total FROM usuario WHERE id_rol = 2")[0]['total'];
$total_estudiantes = consultar($conexion, "SELECT COUNT(*) as total FROM estudiante")[0]['total'];
$total_demeritos = consultar($conexion, "SELECT COUNT(*) as total FROM demerito")[0]['total'];
$total_redenciones = consultar($conexion, "SELECT COUNT(*) as total FROM redencion WHERE estado = 'Finalizada'")[0]['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Panel Administrador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; z-index: 1000; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
        .stat-card { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); padding: 20px; text-align: center; transition: 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-icon { font-size: 2.5rem; margin-bottom: 10px; }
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
        <a href="dashboard.php" class="nav-link active"><i class="fas fa-home"></i> Dashboard</a>
        <a href="gestionar_usuarios.php" class="nav-link"><i class="fas fa-users"></i> Gestionar Usuarios</a>
        <a href="gestionar_estudiantes.php" class="nav-link"><i class="fas fa-user-graduate"></i> Gestionar Estudiantes</a>
        <a href="gestionar_redenciones.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Gestionar Redenciones</a>
        <a href="incidencias.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Deméritos</a>
        <a href="reportes.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
        <hr class="bg-light">
        <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
    </nav>
</div>


    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Panel de Administración</h1>

        <div class="row g-4">
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon text-primary"><i class="fas fa-users"></i></div>
                    <h3><?= $total_usuarios ?></h3>
                    <p>Total Usuarios</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon text-success"><i class="fas fa-chalkboard-teacher"></i></div>
                    <h3><?= $total_docentes ?></h3>
                    <p>Docentes</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon text-info"><i class="fas fa-user-tie"></i></div>
                    <h3><?= $total_directores ?></h3>
                    <p>Directores</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon text-warning"><i class="fas fa-user-graduate"></i></div>
                    <h3><?= $total_estudiantes ?></h3>
                    <p>Estudiantes</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon text-danger"><i class="fas fa-exclamation-triangle"></i></div>
                    <h3><?= $total_demeritos ?></h3>
                    <p>Deméritos Registrados</p>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card">
                    <div class="stat-icon text-success"><i class="fas fa-check-circle"></i></div>
                    <h3><?= $total_redenciones ?></h3>
                    <p>Redenciones Completadas</p>
                </div>
            </div>
        </div>

        <div class="mt-5 text-center">
            <h2><?= $NOMBRE_APP ?></h2>
            <p class="text-muted">Sistema de Méritos y Deméritos Escolares</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
