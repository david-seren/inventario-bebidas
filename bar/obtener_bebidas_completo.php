<?php
// bar/obtener_bebidas_completo.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

try {
    // 1. Traemos todas las bebidas activas
    $stmt = $pdo->query("SELECT id, nombre, stock_actual, unidad_medida, precio_venta FROM bebidas WHERE activo = 1 ORDER BY nombre");
    $bebidas = $stmt->fetchAll();

    // 2. Traemos todos los formatos de venta activos, de una sola vez
    $stmtFormatos = $pdo->query("SELECT id, bebida_id, nombre_formato, ml_por_formato, precio_venta FROM formatos_venta WHERE activo = 1");
    $formatos = $stmtFormatos->fetchAll();

    // 3. Agrupamos los formatos por bebida_id, para "engancharlos" a cada bebida
    foreach ($bebidas as &$bebida) {
        $bebida['formatos'] = array_values(array_filter($formatos, function($f) use ($bebida) {
            return $f['bebida_id'] == $bebida['id'];
        }));
    }
    unset($bebida); // buena práctica al terminar un foreach con referencia (&)

    echo json_encode(['exito' => true, 'bebidas' => $bebidas]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al obtener las bebidas']);
}