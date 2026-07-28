<?php
// bar/corregir_formato.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

$formato_id = filter_input(INPUT_POST, 'formato_id', FILTER_VALIDATE_INT);

if (!$formato_id) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'Formato inválido']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT f.bebida_id, f.nombre_formato, f.ml_por_formato, f.precio_venta, b.precio_compra, b.capacidad_total_ml, b.stock_actual
        FROM formatos_venta f
        JOIN bebidas b ON b.id = f.bebida_id
        WHERE f.id = :formato_id AND f.activo = 1
    ");
    $stmt->execute(['formato_id' => $formato_id]);
    $formato = $stmt->fetch();

    if (!$formato) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Formato no encontrado']);
        exit;
    }

    $precio_compra_proporcional = ($formato['precio_compra'] / $formato['capacidad_total_ml']) * $formato['ml_por_formato'];

    $pdo->beginTransaction();

    $stmtUpdate = $pdo->prepare("UPDATE bebidas SET stock_actual = stock_actual + :ml WHERE id = :id");
    $stmtUpdate->execute(['ml' => $formato['ml_por_formato'], 'id' => $formato['bebida_id']]);

    $nota = 'Corrección: formato ' . $formato['nombre_formato'];

    $stmtInsert = $pdo->prepare("
        INSERT INTO movimientos_stock 
        (bebida_id, tipo_movimiento, cantidad, precio_compra_momento, precio_venta_momento, origen, nota)
        VALUES (:bebida_id, 'ENTRADA', :cantidad, :precio_compra, :precio_venta, 'MANUAL', :nota)
    ");
    $stmtInsert->execute([
        'bebida_id' => $formato['bebida_id'],
        'cantidad' => $formato['ml_por_formato'],
        'precio_compra' => $precio_compra_proporcional,
        'precio_venta' => $formato['precio_venta'],
        'nota' => $nota,
    ]);

    $pdo->commit();

    $nuevoStock = $formato['stock_actual'] + $formato['ml_por_formato'];
    echo json_encode(['exito' => true, 'nuevo_stock' => $nuevoStock]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al registrar la corrección']);
}