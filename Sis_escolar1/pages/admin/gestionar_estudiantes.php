<?php
/**
 * Nombre del Archivo: gestionar_estudiantes
 *
 * Copyright (c) 2025 Anderson Steven Flores Pérez
 * Todos los derechos reservados.
  * Este código está licenciado bajo la Licencia Creative Commons CC BY-NC-SA 4.0.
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

// Obtener filtros
$departamentos = consultar($conexion, "SELECT id_departamento, nombre_departamento FROM departamento ORDER BY nombre_departamento");
$municipios = [];
$distritos = [];

// Filtros recibidos
$id_departamento = $_POST['id_departamento'] ?? null;
$id_municipio = $_POST['id_municipio'] ?? null;
$id_distrito = $_POST['id_distrito'] ?? null;
$id_institucion = $_POST['id_institucion'] ?? null;

// Obtener municipios si se seleccionó un departamento
if ($id_departamento) {
    $municipios = consultar($conexion, "
        SELECT id_municipio, nombre_municipio 
        FROM municipio
        WHERE id_departamento = ? 
        ORDER BY nombre_municipio
    ", [$id_departamento]);
}

// Obtener distritos si se seleccionó un municipio
if ($id_municipio) {
    $distritos = consultar($conexion, "
        SELECT id_distrito, nombre_distrito 
        FROM distrito
        WHERE id_municipio = ? 
        ORDER BY nombre_distrito
    ", [$id_municipio]);
}

// Obtener instituciones si se seleccionó distrito
$instituciones = [];
if ($id_distrito) {
    $instituciones = consultar($conexion, "
        SELECT id_institucion, nombre_institucion 
        FROM institucion
        WHERE id_distrito = ? 
        ORDER BY nombre_institucion
    ", [$id_distrito]);
} else {
    $instituciones = consultar($conexion, "SELECT id_institucion, nombre_institucion FROM institucion ORDER BY nombre_institucion");
}

// Obtener estudiante a editar
$estudiante_editar = null;
if (isset($_GET['editar']) && is_numeric($_GET['editar'])) {
    $estudiante_editar = consultar($conexion, "
        SELECT e.*, u.correo, u.contrasena, u.id_usuario as usuario_id
        FROM estudiante e
        LEFT JOIN usuario u ON e.id_estudiante = u.id_usuario
        WHERE e.id_estudiante = ?
    ", [$_GET['editar']]);

    if (!empty($estudiante_editar)) {
        $estudiante_editar = $estudiante_editar[0];
    }
}

// Procesar creación/edición
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['crear_estudiante'])) {
    $id_estudiante = $_POST['id_estudiante'] ?? null;
    $id_institucion = $_POST['id_institucion'];
    $nie = trim($_POST['nie']);
    $nombre_completo = trim($_POST['nombre_completo']);
    $fecha_nacimiento = $_POST['fecha_nacimiento'];
    $grado = trim($_POST['grado']);
    $seccion = trim($_POST['seccion']);
    $correo = trim($_POST['correo']);
    $contrasena = trim($_POST['contrasena']);

    if (strpos($correo, '@clases.edu.sv') === false) {
        $mensaje = "Los estudiantes deben usar un correo con terminación @clases.edu.sv";
    } else {
        if ($id_estudiante) {
            // Actualizar estudiante
            $sql = "UPDATE estudiante SET id_institucion = ?, nie = ?, nombre_completo = ?,
                    fecha_nacimiento = ?, grado = ?, seccion = ?
                    WHERE id_estudiante = ?";
            $params = [$id_institucion, $nie, $nombre_completo, $fecha_nacimiento, $grado, $seccion, $id_estudiante];

            if (!ejecutar($conexion, $sql, $params)) {
                $mensaje = "Error al actualizar estudiante";
            } else {
                $usuario_existe = consultar($conexion, "SELECT 1 FROM usuario WHERE id_usuario = ?", [$id_estudiante]);

                if (!empty($usuario_existe)) {
                    $sql_usuario = "UPDATE usuario SET correo = ? WHERE id_usuario = ?";
                    $params_usuario = [$correo, $id_estudiante];

                    if (!ejecutar($conexion, $sql_usuario, $params_usuario)) {
                        $mensaje = "Error al actualizar correo";
                    } else {
                        if (!empty($contrasena)) {
                            ejecutar($conexion, "UPDATE usuario SET contrasena = ? WHERE id_usuario = ?", [$contrasena, $id_estudiante]);
                        }
                        $mensaje = "Estudiante actualizado correctamente.";
                    }
                } else {
                    $sql_usuario = "INSERT INTO usuario (id_rol, nombre_completo, correo, contrasena, id_institucion, id_usuario)
                                    VALUES (4, ?, ?, ?, ?, ?)";
                    ejecutar($conexion, $sql_usuario, [$nombre_completo, $correo, $contrasena, $id_institucion, $id_estudiante]);
                    $mensaje = "Estudiante actualizado correctamente.";
                }
            }
        } else {
            // Crear estudiante
            $sql = "INSERT INTO estudiante (id_institucion, nie, nombre_completo, fecha_nacimiento, grado, seccion)
                    VALUES (?, ?, ?, ?, ?, ?) RETURNING id_estudiante";
            $result = consultar($conexion, $sql, [$id_institucion, $nie, $nombre_completo, $fecha_nacimiento, $grado, $seccion]);

            if (!empty($result)) {
                $id_estudiante = $result[0]['id_estudiante'];

                $sql_usuario = "INSERT INTO usuario (id_rol, nombre_completo, correo, contrasena, id_institucion, id_usuario)
                                VALUES (4, ?, ?, ?, ?, ?)";
                ejecutar($conexion, $sql_usuario, [$nombre_completo, $correo, $contrasena, $id_institucion, $id_estudiante]);
                $mensaje = "Estudiante creado correctamente.";
            } else {
                $mensaje = "Error al crear estudiante";
            }
        }
    }
}

/* ============================================================
   🔥 FILTRO EN CASCADA COMPLETO (DEPARTAMENTO → INSTITUCIÓN)
   ============================================================ */

$where = [];
$params = [];

if ($id_departamento) {
    $where[] = "i.id_departamento = ?";
    $params[] = $id_departamento;
}

if ($id_municipio) {
    $where[] = "i.id_municipio = ?";
    $params[] = $id_municipio;
}

if ($id_distrito) {
    $where[] = "i.id_distrito = ?";
    $params[] = $id_distrito;
}

if ($id_institucion) {
    $where[] = "e.id_institucion = ?";
    $params[] = $id_institucion;
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

$estudiantes = consultar($conexion, "
    SELECT 
        e.*, 
        i.nombre_institucion, 
        u.correo
    FROM estudiante e
    LEFT JOIN institucion i ON e.id_institucion = i.id_institucion
    LEFT JOIN usuario u ON e.id_estudiante = u.id_usuario
    $where_clause
    ORDER BY e.nombre_completo
", $params);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Gestionar Estudiantes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; transition: all 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #334155; color: white; }
        .content { margin-left: 280px; padding: 20px; }
        .required:after { content: " *"; color: red; }
        .filter-card { margin-bottom: 20px; }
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
            <a href="gestionar_estudiantes.php" class="nav-link active"><i class="fas fa-user-graduate"></i> Gestionar Estudiantes</a>
            <a href="gestionar_redenciones.php" class="nav-link"><i class="fas fa-exchange-alt"></i> Gestionar Redenciones</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h1 class="mb-4">Gestionar Estudiantes</h1>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= strpos($mensaje, 'correctamente') ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Filtros -->
        <div class="card filter-card shadow">
            <div class="card-header bg-info text-white">
                <i class="fas fa-filter me-2"></i> Filtrar Estudiantes
            </div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <div class="col-md-3">
                        <label>Departamento</label>
                        <select name="id_departamento" class="form-select" onchange="this.form.submit()">
                            <option value="">-- Todos --</option>
                            <?php foreach ($departamentos as $d): ?>
                                <option value="<?= $d['id_departamento'] ?>" <?= $id_departamento == $d['id_departamento'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($d['nombre_departamento']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label>Municipio</label>
                        <select name="id_municipio" class="form-select" onchange="this.form.submit()" <?= !$id_departamento ? 'disabled' : '' ?>>
                            <option value="">-- Todos --</option>
                            <?php foreach ($municipios as $m): ?>
                                <option value="<?= $m['id_municipio'] ?>" <?= $id_municipio == $m['id_municipio'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['nombre_municipio']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label>Distrito</label>
                        <select name="id_distrito" class="form-select" onchange="this.form.submit()" <?= !$id_municipio ? 'disabled' : '' ?>>
                            <option value="">-- Todos --</option>
                            <?php foreach ($distritos as $dist): ?>
                                <option value="<?= $dist['id_distrito'] ?>" <?= $id_distrito == $dist['id_distrito'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($dist['nombre_distrito']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label>Institución</label>
                        <select name="id_institucion" class="form-select" onchange="this.form.submit()" <?= !$id_distrito ? 'disabled' : '' ?>>
                            <option value="">-- Todas --</option>
                            <?php foreach ($instituciones as $i): ?>
                                <option value="<?= $i['id_institucion'] ?>" <?= $id_institucion == $i['id_institucion'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($i['nombre_institucion']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </form>
            </div>
        </div>

        <!-- Formulario para gestionar estudiantes -->
        <div class="card mb-4 shadow">
            <div class="card-header bg-primary text-white">
                <?= $estudiante_editar ? 'Editar Estudiante' : 'Crear Nuevo Estudiante' ?>
            </div>
            <div class="card-body">
                <form method="post" class="row g-3">
                    <input type="hidden" name="crear_estudiante" value="1">
                    <input type="hidden" name="id_estudiante" value="<?= $estudiante_editar['id_estudiante'] ?? '' ?>">

                    <div class="col-md-6">
                        <label class="required">Nombre Completo</label>
                        <input type="text" name="nombre_completo" class="form-control" 
                               value="<?= $estudiante_editar['nombre_completo'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="required">NIE</label>
                        <input type="text" name="nie" class="form-control"
                               value="<?= $estudiante_editar['nie'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label>Fecha de Nacimiento</label>
                        <input type="date" name="fecha_nacimiento" class="form-control" 
                               value="<?= $estudiante_editar['fecha_nacimiento'] ?? '' ?>">
                    </div>

                    <div class="col-md-4">
                        <label class="required">Institución</label>
                        <select name="id_institucion" class="form-select" required>
                            <option value="">-- Seleccionar institución --</option>
                            <?php foreach ($instituciones as $i): ?>
                                <option value="<?= $i['id_institucion'] ?>" 
                                    <?= ($estudiante_editar && $estudiante_editar['id_institucion'] == $i['id_institucion']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($i['nombre_institucion']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="required">Grado</label>
                        <input type="text" name="grado" class="form-control" 
                               value="<?= $estudiante_editar['grado'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="required">Sección</label>
                        <input type="text" name="seccion" class="form-control" 
                               value="<?= $estudiante_editar['seccion'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label class="required">Correo</label>
                        <input type="email" name="correo" class="form-control"
                               value="<?= $estudiante_editar['correo'] ?? '' ?>" required>
                    </div>

                    <div class="col-md-6">
                        <label <?= !$estudiante_editar ? 'class="required"' : '' ?>>Contraseña</label>
                        <input type="password" name="contrasena" class="form-control"
                               value="<?= !$estudiante_editar ? '123456' : '' ?>"
                               <?= !$estudiante_editar ? 'required' : '' ?>>
                        <?php if ($estudiante_editar): ?>
                            <div class="form-text">Dejar vacío para mantener la contraseña actual</div>
                        <?php endif; ?>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary" type="submit">
                            <i class="fas fa-save me-1"></i>
                            <?= $estudiante_editar ? 'Guardar Cambios' : 'Guardar Estudiante' ?>
                        </button>
                        <?php if ($estudiante_editar): ?>
                            <a href="gestionar_estudiantes.php" class="btn btn-secondary">Cancelar</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Lista de estudiantes -->
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                Lista de Estudiantes
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>NIE</th>
                                <th>Nombre Completo</th>
                                <th>Correo</th>
                                <th>Grado/Sección</th>
                                <th>Institución</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($estudiantes as $e): ?>
                            <tr>
                                <td><?= $e['nie'] ?></td>
                                <td><?= htmlspecialchars($e['nombre_completo']) ?></td>
                                <td><?= htmlspecialchars($e['correo'] ?? 'N/A') ?></td>
                                <td><?= $e['grado'] ?> - <?= $e['seccion'] ?></td>
                                <td><?= htmlspecialchars($e['nombre_institucion'] ?? 'N/A') ?></td>
                                <td>
                                    <a href="?editar=<?= $e['id_estudiante'] ?>" class="btn btn-sm btn-info">
                                        <i class="fas fa-edit"></i> Editar
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
