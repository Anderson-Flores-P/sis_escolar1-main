<?php
/**
 * Nombre del Archivo: db.php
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
// includes/db.php
function conectar() {
    // Incluir configuración con variables globales
    global $SERVIDOR, $PUERTO, $BASE, $USUARIO, $CLAVE, $DESARROLLO;
    include dirname(__DIR__) . "/config/config.php";

    $dsn = "pgsql:host=$SERVIDOR;port=$PUERTO;dbname=$BASE";
    try {
        $conexion = new PDO($dsn, $USUARIO, $CLAVE);
        $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $conexion->setAttribute(PDO::ATTR_EMULATE_PREPARES, true);
        $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        $conexion = false;
        if ($DESARROLLO) {
            echo "<pre class='alert alert-danger'>Error de conexión: " . $e->getMessage() . "</pre>";
        }
    }
    return $conexion;
}

function consultar($conexion, $sql, $datos = array()) {
    global $DESARROLLO;
    $registros = array();
    try {
        $sentencia = $conexion->prepare($sql);
        if ($sentencia->execute($datos)) {
            $registros = $sentencia->fetchAll(PDO::FETCH_ASSOC);
        } else {
            if ($DESARROLLO) {
                echo "<pre class='alert alert-danger'>Error SQL: " . print_r($sentencia->errorInfo(), true) . "</pre>";
            }
        }
    } catch (Exception $e) {
        if ($DESARROLLO) {
            echo "<pre class='alert alert-danger'>Excepción: " . $e->getMessage() . "</pre>";
        }
    }
    return $registros;
}

function ejecutar($conexion, $sql, $datos = array()) {
    global $DESARROLLO;
    $resultado = false;
    try {
        $sentencia = $conexion->prepare($sql);
        $resultado = $sentencia->execute($datos);
        if (!$resultado && $DESARROLLO) {
            echo "<pre class='alert alert-danger'>Error al ejecutar: " . print_r($sentencia->errorInfo(), true) . "</pre>";
        }
    } catch (Exception $e) {
        if ($DESARROLLO) {
            echo "<pre class='alert alert-danger'>Excepción: " . $e->getMessage() . "</pre>";
        }
    }
    return $resultado;
}
?>
