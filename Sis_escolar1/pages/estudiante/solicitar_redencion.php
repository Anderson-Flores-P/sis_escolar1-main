<?php
/**
 * Nombre del Archivo: solicitar_redencion.php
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

// Seguridad: Solo estudiantes (rol = 4)
if (!isset($_SESSION['usuario_id']) || $_SESSION['usuario_rol'] != 4) {
    header("Location: ../../public/index.php");
    exit();
}

$conexion = conectar();
$id_estudiante = $_SESSION['usuario_id'];
$id_demerito = $_GET['id'] ?? null;

if (!$id_demerito) {
    header("Location: mis_demeritos.php");
    exit();
}

// Obtener información del demérito
$demerito = consultar($conexion, "
    SELECT d.id_demerito, i.descripcion as incidencia, d.fecha_registro, d.puntos,
           u.nombre_completo as docente, d.lugar, d.descripcion as detalles, d.castigo
    FROM demerito d
    JOIN incidencia i ON d.id_incidencia = i.id_incidencia
    JOIN usuario u ON d.id_docente = u.id_usuario
    WHERE d.id_demerito = ? AND d.id_estudiante = ?
", [$id_demerito, $id_estudiante]);

if (empty($demerito)) {
    header("Location: mis_demeritos.php");
    exit();
}

$demerito = $demerito[0];

// Procesar solicitud de redención
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $observaciones = trim($_POST['observaciones']);

    // Insertar solicitud de redención
    $sql = "INSERT INTO redencion (id_estudiante, id_demerito, observaciones)
            VALUES (?, ?, ?)";
    if (ejecutar($conexion, $sql, [$id_estudiante, $id_demerito, $observaciones])) {
        $mensaje = "Solicitud de redención enviada correctamente.";
        header("Location: redenciones.php");
        exit();
    } else {
        $mensaje = "Error al enviar la solicitud de redención.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $NOMBRE_APP ?> - Solicitar Redención</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark bg-primary">
        <div class="container-fluid">
            <span class="navbar-brand">
                <i class="fas fa-exchange-alt"></i> <strong><?= $NOMBRE_APP ?></strong> - Solicitar Redención
            </span>
            <div class="d-flex">
                <span class="text-white me-3"><?= htmlspecialchars($_SESSION['usuario_nombre']) ?></span>
                <a href="mis_demeritos.php" class="btn btn-light btn-sm me-2">
                    <i class="fas fa-arrow-left me-1"></i> Volver a Deméritos
                </a>
                <a href="../../includes/logout.php" class="btn btn-light btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i> Cerrar Sesión
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-3">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <i class="fas fa-exchange-alt me-2"></i> Solicitar Redención de Demérito
                    </div>
                    <div class="card-body">
                        <?php if (isset($mensaje)): ?>
                            <div class="alert alert-<?= strpos($mensaje, 'correctamente') ? 'success' : 'danger' ?> alert-dismissible fade show">
                                <?= $mensaje ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>

                        <div class="mb-4">
                            <h5>Detalle del Demérito</h5>
                            <div class="card">
                                <div class="card-body">
                                    <p><strong>Incidencia:</strong> <?= htmlspecialchars($demerito['incidencia']) ?></p>
                                    <p><strong>Fecha:</strong> <?= (new DateTime($demerito['fecha_registro']))->format('d/m/Y H:i') ?></p>
                                    <p><strong>Docente:</strong> <?= htmlspecialchars($demerito['docente']) ?></p>
                                    <p><strong>Lugar:</strong> <?= htmlspecialchars($demerito['lugar']) ?></p>
                                    <p><strong>Puntos:</strong> <?= $demerito['puntos'] ?></p>
                                    <p><strong>Descripción:</strong></p>
                                    <div class="border p-2 bg-light"><?= nl2br(htmlspecialchars($demerito['detalles'])) ?></div>
                                    <?php if (!empty($demerito['castigo'])): ?>
                                        <p class="mt-2"><strong>Castigo:</strong> <?= htmlspecialchars($demerito['castigo']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <form method="post">
                            <div class="mb-3">
                                <label>Observaciones (opcional)</label>
                                <textarea name="observaciones" class="form-control" rows="4" placeholder="Explica por qué deberías redimir este demérito..."></textarea>
                            </div>

                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-paper-plane me-1"></i> Enviar Solicitud de Redención
                                </button>
                                <a href="mis_demeritos.php" class="btn btn-outline-secondary">
                                    <i class="fas fa-times me-1"></i> Cancelar
                                </a>
                            </div>
                        </form>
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
