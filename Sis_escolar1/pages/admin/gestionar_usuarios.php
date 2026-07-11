<?php
/**
 * Nombre del Archivo: gestionar_usuarios.php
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
$mensaje = "";

// === PROCESAR FORMULARIO ===
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = $_POST['accion'] ?? '';
    $id_usuario = $_POST['id_usuario'] ?? null;
    $nie = trim($_POST['nie'] ?? '');
    $dui = trim($_POST['dui'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $id_rol = $_POST['id_rol'] ?? '';
    $id_distrito_reside = $_POST['id_distrito_reside'] ?? null;
    $id_institucion_labora = $_POST['id_institucion_labora'] ?? null;
    $contrasena = $_POST['contrasena'] ?? '';

    // Validar campos obligatorios
    if (empty($nie) || empty($correo) || empty($nombre_completo) || empty($id_rol)) {
        $mensaje = "Todos los campos marcados son obligatorios";
    } else {
        if ($accion == "crear") {
            $sql = "INSERT INTO usuario (id_institucion, id_rol, nie, dui, nombre_completo, correo, contrasena, id_distrito_reside)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $params = [$id_institucion_labora, $id_rol, $nie, $dui, $nombre_completo, $correo, $contrasena, $id_distrito_reside];
            if (ejecutar($conexion, $sql, $params)) {
                $mensaje = "Usuario creado con éxito";
            }
        }

        if ($accion == "editar" && $id_usuario) {
            if (!empty($contrasena)) {
                $sql = "UPDATE usuario SET id_institucion=?, id_rol=?, nie=?, dui=?, nombre_completo=?, correo=?, contrasena=?, id_distrito_reside=? WHERE id_usuario=?";
                $params = [$id_institucion_labora, $id_rol, $nie, $dui, $nombre_completo, $correo, $contrasena, $id_distrito_reside, $id_usuario];
            } else {
                $sql = "UPDATE usuario SET id_institucion=?, id_rol=?, nie=?, dui=?, nombre_completo=?, correo=?, id_distrito_reside=? WHERE id_usuario=?";
                $params = [$id_institucion_labora, $id_rol, $nie, $dui, $nombre_completo, $correo, $id_distrito_reside, $id_usuario];
            }
            if (ejecutar($conexion, $sql, $params)) {
                $mensaje = "Usuario actualizado con éxito";
            }
        }

        if ($accion == "eliminar" && $id_usuario) {
            if (ejecutar($conexion, "DELETE FROM usuario WHERE id_usuario=?", [$id_usuario])) {
                $mensaje = "Usuario eliminado con éxito";
            }
        }
    }
}

// === DATOS PARA FORMULARIO ===
$roles = consultar($conexion, "SELECT * FROM rol ORDER BY id_rol");

// Distritos para residencia
$distritos_residencia = consultar($conexion, "
    SELECT d.id_distrito, d.nombre_distrito, m.nombre_municipio, dep.nombre_departamento
    FROM distrito d
    JOIN municipio m ON d.id_municipio = m.id_municipio
    JOIN departamento dep ON m.id_departamento = dep.id_departamento
    ORDER BY dep.nombre_departamento, m.nombre_municipio, d.nombre_distrito
");

// Departamentos para lugar de trabajo
$departamentos = consultar($conexion, "SELECT * FROM departamento ORDER BY nombre_departamento");

// Municipios para filtrado
$municipios_all = consultar($conexion, "SELECT id_departamento, id_municipio, nombre_municipio FROM municipio");

// Distritos para filtrado
$distritos_all = consultar($conexion, "SELECT id_municipio, id_distrito, nombre_distrito FROM distrito");

// Instituciones para filtrado
$instituciones_all = consultar($conexion, "
    SELECT i.id_institucion, i.nombre_institucion, i.id_distrito,
           d.nombre_distrito, m.nombre_municipio, dep.nombre_departamento
    FROM institucion i
    JOIN distrito d ON i.id_distrito = d.id_distrito
    JOIN municipio m ON d.id_municipio = m.id_municipio
    JOIN departamento dep ON m.id_departamento = dep.id_departamento
");

// LISTADO DE USUARIOS CON TODOS LOS DATOS
$usuarios = consultar($conexion, "
    SELECT u.*, r.nombre as rol,
           i.nombre_institucion,
           dep.nombre_departamento as depto_inst,
           m.nombre_municipio,
           d.nombre_distrito as distrito_inst,
           dr.nombre_distrito as distrito_reside,
           mr.nombre_municipio as municipio_reside,
           der.nombre_departamento as depto_reside
    FROM usuario u
    JOIN rol r ON u.id_rol = r.id_rol
    LEFT JOIN institucion i ON u.id_institucion = i.id_institucion
    LEFT JOIN distrito d ON i.id_distrito = d.id_distrito
    LEFT JOIN municipio m ON d.id_municipio = m.id_municipio
    LEFT JOIN departamento dep ON m.id_departamento = dep.id_departamento
    LEFT JOIN distrito dr ON u.id_distrito_reside = dr.id_distrito
    LEFT JOIN municipio mr ON dr.id_municipio = mr.id_municipio
    LEFT JOIN departamento der ON mr.id_departamento = der.id_departamento
    ORDER BY u.nombre_completo
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $NOMBRE_APP ?> - Gestión de Usuarios</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; }
        .sidebar { position: fixed; top: 0; left: 0; height: 100vh; width: 280px; background: #1e293b; padding-top: 20px; color: white; }
        .sidebar .nav-link { color: #cbd5e1; padding: 12px 20px; border-radius: 8px; margin: 5px 15px; }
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
            <a href="gestionar_usuarios.php" class="nav-link active"><i class="fas fa-users"></i> Gestionar Usuarios</a>
            <a href="gestionar_estudiantes.php" class="nav-link"><i class="fas fa-user-graduate"></i> Gestionar Estudiantes</a>
            <a href="incidencias.php" class="nav-link"><i class="fas fa-exclamation-triangle"></i> Deméritos</a>
            <a href="reportes.php" class="nav-link"><i class="fas fa-chart-bar"></i> Reportes</a>
            <hr class="bg-light">
            <a href="../../includes/logout.php" class="nav-link text-danger"><i class="fas fa-sign-out-alt"></i> Cerrar Sesión</a>
        </nav>
    </div>

    <!-- Contenido -->
    <div class="content">
        <h2 class="mb-4">Gestión de Usuarios</h2>
        <?php if($mensaje): ?>
            <div class="alert alert-<?= strpos($mensaje, 'éxito') ? 'success' : 'danger' ?> alert-dismissible fade show">
                <?= $mensaje ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Formulario -->
        <div class="card mb-4 shadow">
            <div class="card-header bg-primary text-white">Crear / Editar Usuario</div>
            <div class="card-body">
                <form method="post">
                    <input type="hidden" name="accion" value="crear">
                    <input type="hidden" name="id_usuario">

                    <!-- Datos básicos -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-2">
                            <label class="required">NIE</label>
                            <input type="text" name="nie" class="form-control" required>
                        </div>
                        <div class="col-md-2">
                            <label>DUI</label>
                            <input type="text" name="dui" class="form-control" placeholder="Opcional">
                        </div>
                        <div class="col-md-3">
                            <label class="required">Correo</label>
                            <input type="email" name="correo" class="form-control" required>
                        </div>
                        <div class="col-md-3">
                            <label>Contraseña</label>
                            <input type="password" name="contrasena" class="form-control" placeholder="Dejar vacío para no cambiar">
                        </div>
                        <div class="col-md-2">
                            <label class="required">Rol</label>
                            <select name="id_rol" class="form-select" required>
                                <option value="">-- Seleccionar --</option>
                                <?php foreach($roles as $r): ?>
                                    <option value="<?= $r['id_rol'] ?>"><?= $r['nombre'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="required">Nombre Completo</label>
                            <input type="text" name="nombre_completo" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="required">Distrito donde reside</label>
                            <select name="id_distrito_reside" class="form-select" required>
                                <option value="">-- Seleccionar distrito --</option>
                                <?php foreach($distritos_residencia as $d): ?>
                                    <option value="<?= $d['id_distrito'] ?>">
                                        <?= $d['nombre_departamento'] ?> → <?= $d['nombre_municipio'] ?> → <?= $d['nombre_distrito'] ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Lugar de trabajo -->
                    <div class="row g-3 border-top pt-3">
                        <div class="col-12 fw-bold text-primary">Institución donde labora</div>
                        <div class="col-md-4">
                            <label class="required">Departamento</label>
                            <select name="id_departamento_labora" id="depto_labora" class="form-select" required onchange="filtrarInstitucion()">
                                <option value="">-- Seleccionar departamento --</option>
                                <?php foreach($departamentos as $d): ?>
                                    <option value="<?= $d['id_departamento'] ?>"><?= $d['nombre_departamento'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="required">Municipio</label>
                            <select id="municipio_labora" class="form-select" disabled required>
                                <option value="">-- Seleccionar municipio --</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="required">Distrito</label>
                            <select id="distrito_labora" class="form-select" disabled required>
                                <option value="">-- Seleccionar distrito --</option>
                            </select>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-12">
                            <label class="required">Institución</label>
                            <select name="id_institucion_labora" id="institucion_labora" class="form-select" disabled required>
                                <option value="">-- Seleccionar institución --</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-success btn-lg">Guardar Usuario</button>
                        <button type="reset" class="btn btn-outline-secondary btn-lg">Limpiar Formulario</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de Usuarios -->
        <div class="card shadow">
            <div class="card-header bg-dark text-white">
                <i class="fas fa-table me-2"></i> Lista de Usuarios Registrados
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>NIE</th>
                                <th>DUI</th>
                                <th>Nombre Completo</th>
                                <th>Rol</th>
                                <th>Residencia</th>
                                <th>Institución</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($usuarios as $u): ?>
                            <tr>
                                <td><?= $u['nie'] ?></td>
                                <td><?= isset($u['dui']) && !empty($u['dui']) ? $u['dui'] : 'N/A' ?></td>
                                <td><strong><?= htmlspecialchars($u['nombre_completo']) ?></strong></td>
                                <td><span class="badge bg-<?= $u['id_rol'] == 3 ? 'danger' : ($u['id_rol'] == 1 ? 'success' : 'info') ?>"><?= $u['rol'] ?></span></td>
                                <td>
                                    <?php if(isset($u['distrito_reside'])): ?>
                                        <?= $u['depto_reside'] ?> → <?= $u['municipio_reside'] ?> → <?= $u['distrito_reside'] ?>
                                    <?php else: ?>
                                        <em class="text-danger">Sin residencia</em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($u['nombre_institucion']): ?>
                                        <strong><?= $u['nombre_institucion'] ?></strong><br>
                                        <small class="text-muted"><?= $u['depto_inst'] ?> → <?= $u['nombre_municipio'] ?> → <?= $u['distrito_inst'] ?></small>
                                    <?php else: ?>
                                        <em class="text-danger">Sin institución</em>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-warning" onclick="editar(<?= htmlspecialchars(json_encode($u)) ?>)">
                                        <i class="fas fa-edit me-1"></i> Editar
                                    </button>
                                    <form method="post" style="display:inline" onsubmit="return confirm('¿Estás seguro de eliminar este usuario?')">
                                        <input type="hidden" name="accion" value="eliminar">
                                        <input type="hidden" name="id_usuario" value="<?= $u['id_usuario'] ?>">
                                        <button class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash me-1"></i> Eliminar
                                        </button>
                                    </form>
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
    // Datos para filtrado en cascada
    const municipios_all = <?= json_encode($municipios_all) ?>;
    const distritos_all = <?= json_encode($distritos_all) ?>;
    const instituciones_all = <?= json_encode($instituciones_all) ?>;

    function filtrarInstitucion() {
        const deptoSelect = document.getElementById('depto_labora');
        const muniSelect = document.getElementById('municipio_labora');
        const distSelect = document.getElementById('distrito_labora');
        const instSelect = document.getElementById('institucion_labora');

        // Limpiar selects dependientes
        muniSelect.innerHTML = '<option value="">-- Seleccionar municipio --</option>';
        muniSelect.disabled = true;
        distSelect.innerHTML = '<option value="">-- Seleccionar distrito --</option>';
        distSelect.disabled = true;
        instSelect.innerHTML = '<option value="">-- Seleccionar institución --</option>';
        instSelect.disabled = true;

        const deptoId = deptoSelect.value;
        if (!deptoId) return;

        // Filtrar municipios por departamento
        const muns = municipios_all.filter(m => m.id_departamento == deptoId);
        muns.forEach(m => {
            muniSelect.innerHTML += `<option value="${m.id_municipio}">${m.nombre_municipio}</option>`;
        });
        muniSelect.disabled = false;

        // Evento para cuando se seleccione un municipio
        muniSelect.onchange = () => {
            const muniId = muniSelect.value;
            distSelect.innerHTML = '<option value="">-- Seleccionar distrito --</option>';
            distSelect.disabled = true;
            instSelect.innerHTML = '<option value="">-- Seleccionar institución --</option>';
            instSelect.disabled = true;

            if (!muniId) return;

            // Filtrar distritos por municipio
            const dists = distritos_all.filter(d => d.id_municipio == muniId);
            dists.forEach(d => {
                distSelect.innerHTML += `<option value="${d.id_distrito}">${d.nombre_distrito}</option>`;
            });
            distSelect.disabled = false;

            // Evento para cuando se seleccione un distrito
            distSelect.onchange = () => {
                const distId = distSelect.value;
                instSelect.innerHTML = '<option value="">-- Seleccionar institución --</option>';
                instSelect.disabled = true;

                if (!distId) return;

                // Filtrar instituciones por distrito
                const insts = instituciones_all.filter(i => i.id_distrito == distId);
                insts.forEach(i => {
                    instSelect.innerHTML += `<option value="${i.id_institucion}">${i.nombre_institucion}</option>`;
                });
                instSelect.disabled = false;
            };
        };
    }

    function editar(u) {
        document.querySelector('[name="accion"]').value = "editar";
        document.querySelector('[name="id_usuario"]').value = u.id_usuario;
        document.querySelector('[name="nie"]').value = u.nie;
        document.querySelector('[name="dui"]').value = u.dui || '';
        document.querySelector('[name="correo"]').value = u.correo;
        document.querySelector('[name="nombre_completo"]').value = u.nombre_completo;
        document.querySelector('[name="id_rol"]').value = u.id_rol;
        document.querySelector('[name="id_distrito_reside"]').value = u.id_distrito_reside;

        // Cargar lugar de trabajo
        setTimeout(() => {
            const deptoSelect = document.getElementById('depto_labora');
            if (u.id_departamento_labora) {
                deptoSelect.value = u.id_departamento_labora;
                filtrarInstitucion();

                setTimeout(() => {
                    const muniSelect = document.getElementById('municipio_labora');
                    if (muniSelect.options.length > 1 && u.id_municipio_labora) {
                        muniSelect.value = u.id_municipio_labora;
                        muniSelect.dispatchEvent(new Event('change'));

                        setTimeout(() => {
                            const distSelect = document.getElementById('distrito_labora');
                            if (distSelect.options.length > 1 && u.id_distrito_labora) {
                                distSelect.value = u.id_distrito_labora;
                                distSelect.dispatchEvent(new Event('change'));

                                setTimeout(() => {
                                    const instSelect = document.getElementById('institucion_labora');
                                    if (instSelect.options.length > 1) {
                                        instSelect.value = u.id_institucion;
                                    }
                                }, 300);
                            }
                        }, 300);
                    }
                }, 300);
            }
        }, 100);

        // Cambiar texto del botón
        document.querySelector('button[type="submit"]').textContent = "Actualizar Usuario";
        document.querySelector('button[type="submit"]').classList.replace("btn-success", "btn-primary");
        scrollTo(0, 0);
    }
    </script>
</body>
</html>
