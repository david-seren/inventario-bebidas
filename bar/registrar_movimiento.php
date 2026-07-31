<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

// 1. Recibimos y validamos los datos de entrada
$bebida_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$tipo = $_POST['tipo'] ?? null;
$precio_compra_nuevo = filter_input(INPUT_POST, 'precio_compra', FILTER_VALIDATE_FLOAT);

if (!$bebida_id || !in_array($tipo, ['ENTRADA', 'SALIDA'])) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'Datos inválidos']);
    exit;
}

$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT, [
    'options' => ['default' => 1, 'min_range' => 1]
]);

try {
    $stmt = $pdo->prepare("SELECT precio_compra, precio_venta, stock_actual FROM bebidas WHERE id = :id AND activo = 1");
    $stmt->execute(['id' => $bebida_id]);
    $bebida = $stmt->fetch();

    if (!$bebida) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Bebida no encontrada']);
        exit;
    }

    if ($tipo === 'SALIDA' && $bebida['stock_actual'] < $cantidad) {
        echo json_encode(['exito' => false, 'mensaje' => 'No queda stock de esta bebida']);
        exit;
    }

    $pdo->beginTransaction();

    $cambio = ($tipo === 'ENTRADA') ? $cantidad : -$cantidad;

    $stmtUpdate = $pdo->prepare("UPDATE bebidas SET stock_actual = stock_actual + :cambio WHERE id = :id");
    $stmtUpdate->execute(['cambio' => $cambio, 'id' => $bebida_id]);

    $precio_a_usar = ($precio_compra_nuevo !== false && $precio_compra_nuevo !== null) ? $precio_compra_nuevo : $bebida['precio_compra'];

    $stmtInsert = $pdo->prepare("
        INSERT INTO movimientos_stock 
        (bebida_id, tipo_movimiento, cantidad, precio_compra_momento, precio_venta_momento, origen)
        VALUES (:bebida_id, :tipo, :cantidad, :precio_compra, :precio_venta, 'MANUAL')
    ");
    $stmtInsert->execute([
        'bebida_id' => $bebida_id,
        'tipo' => $tipo,
        'cantidad' => $cantidad,
        'precio_compra' => $precio_a_usar,
        'precio_venta' => $bebida['precio_venta'],
    ]);

    // Si es una entrada y el precio cambió, actualizamos el precio "oficial" de la bebida
    if ($tipo === 'ENTRADA' && $precio_a_usar != $bebida['precio_compra']) {
        $stmtActualizarPrecio = $pdo->prepare("UPDATE bebidas SET precio_compra = :precio WHERE id = :id");
        $stmtActualizarPrecio->execute(['precio' => $precio_a_usar, 'id' => $bebida_id]);
    }

    $pdo->commit();

    $nuevoStock = $bebida['stock_actual'] + $cambio;
    echo json_encode(['exito' => true, 'nuevo_stock' => $nuevoStock]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al registrar el movimiento']);
}