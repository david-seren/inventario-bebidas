<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

// 1. Recibimos y validamos los datos de entrada
$bebida_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$tipo = $_POST['tipo'] ?? null;


// POSIBILIDAD DE INGRESAR MAS UNIDADES DE GOLPE 

$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT, [
    'options' => ['default' => 1, 'min_range' => 1]
]);

if (!$bebida_id || !in_array($tipo, ['ENTRADA', 'SALIDA'])) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'Datos inválidos']);
    exit;
}

try {
    // 2. Buscamos la bebida para obtener sus precios y stock actual
    $stmt = $pdo->prepare("SELECT precio_compra, precio_venta, stock_actual FROM bebidas WHERE id = :id AND activo = 1");
    $stmt->execute(['id' => $bebida_id]);
    $bebida = $stmt->fetch();

    if (!$bebida) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Bebida no encontrada']);
        exit;
    }

    // 3. Si es SALIDA, comprobamos que haya stock suficiente
    if ($tipo === 'SALIDA' && $bebida['stock_actual'] <= 0) {
        echo json_encode(['exito' => false, 'mensaje' => 'No queda stock de esta bebida']);
        exit;
    }

    // 4. Iniciamos la transacción 
    $pdo->beginTransaction();

    $cambio = ($tipo === 'ENTRADA') ? $cantidad : -$cantidad;

    $stmtUpdate = $pdo->prepare("UPDATE bebidas SET stock_actual = stock_actual + :cambio WHERE id = :id");
    $stmtUpdate->execute(['cambio' => $cambio, 'id' => $bebida_id]);

    $stmtInsert = $pdo->prepare("
        INSERT INTO movimientos_stock 
        (bebida_id, tipo_movimiento, cantidad, precio_compra_momento, precio_venta_momento, origen)
        VALUES (:bebida_id, :tipo, :cantidad, :precio_compra, :precio_venta, 'MANUAL')
    ");
    $stmtInsert->execute([
        'bebida_id' => $bebida_id,
        'tipo' => $tipo,
        'cantidad' => $cantidad,
        'precio_compra' => $bebida['precio_compra'],
        'precio_venta' => $bebida['precio_venta'],
    ]);

    // 5. Todo bien, confirmamos
    $pdo->commit();

    // Devolvemos el nuevo stock para que el JS actualice la pantalla
    $nuevoStock = $bebida['stock_actual'] + $cambio;
    echo json_encode(['exito' => true, 'nuevo_stock' => $nuevoStock]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al registrar el movimiento']);
}