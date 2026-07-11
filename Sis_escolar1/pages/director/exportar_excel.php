<?php
/**
 * Nombre del Archivo: exportar_excel.php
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
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';

$conexion = conectar();
$id_institucion = $_GET['institucion'];
$tipo = $_GET['tipo'];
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

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=reporte_' . $tipo . '.csv');

$output = fopen('php://output', 'w');

// Exportar reportes por docente
if ($tipo == 'docentes') {
    fputcsv($output, ['Docente', 'Deméritos Totales', 'Validados por Docente', 'Validados por Director']);

    $reportes = consultar($conexion, "
        SELECT u.nombre_completo as docente,
               COUNT(d.id_demerito) as total_demeritos,
               SUM(CASE WHEN d.estado_validacion = 'Validado' THEN 1 ELSE 0 END) as validados_docente,
               SUM(CASE WHEN d.estado_director = 'Validado' THEN 1 ELSE 0 END) as validados_director
        FROM usuario u
        LEFT JOIN demerito d ON u.id_usuario = d.id_docente
        WHERE u.id_institucion = ? AND u.id_rol = 1 $filtro_fecha
        GROUP BY u.nombre_completo
        ORDER BY total_demeritos DESC
    ", [$id_institucion]);

    foreach ($reportes as $r) {
        fputcsv($output, [
            $r['docente'],
            $r['total_demeritos'],
            $r['validados_docente'],
            $r['validados_director']
        ]);
    }
}

// Exportar reportes por estudiante
elseif ($tipo == 'estudiantes') {
    fputcsv($output, ['Estudiante', 'NIE', 'Grado/Sección', 'Deméritos Totales', 'Validados por Docente', 'Validados por Director']);

    $reportes = consultar($conexion, "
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
    ", [$id_institucion, $id_institucion]);

    foreach ($reportes as $r) {
        fputcsv($output, [
            $r['estudiante'],
            $r['nie'],
            $r['grado'] . ($r['seccion'] ? " - " . $r['seccion'] : ""),
            $r['total_demeritos'],
            $r['validados_docente'],
            $r['validados_director']
        ]);
    }
}

// Exportar reportes por incidencia
elseif ($tipo == 'incidencias') {
    fputcsv($output, ['Incidencia', 'Deméritos Totales', 'Validados por Docente', 'Validados por Director']);

    $reportes = consultar($conexion, "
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
    ", [$id_institucion]);

    foreach ($reportes as $r) {
        fputcsv($output, [
            $r['incidencia'],
            $r['total_demeritos'],
            $r['validados_docente'],
            $r['validados_director']
        ]);
    }
}

fclose($output);
?>
