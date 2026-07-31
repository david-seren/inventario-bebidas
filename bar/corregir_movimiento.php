<?php
// En este punto corregimos movimmiento por cambio/error en bebidas

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

$bebida_id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT, [
    'options' => ['default' => 1, 'min_range' => 1]
]);

if (!$bebida_id) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'Bebida inválida']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT nombre, precio_compra, precio_venta, stock_actual FROM bebidas WHERE id = :id AND activo = 1");
    $stmt->execute(['id' => $bebida_id]);
    $bebida = $stmt->fetch();

    if (!$bebida) {
        http_response_code(404);
        echo json_encode(['exito' => false, 'mensaje' => 'Bebida no encontrada']);
        exit;
    }

    $pdo->beginTransaction();

    $stmtUpdate = $pdo->prepare("UPDATE bebidas SET stock_actual = stock_actual + :cantidad WHERE id = :id");
    $stmtUpdate->execute(['cantidad' => $cantidad, 'id' => $bebida_id]);

    $nota = 'Corrección: devolución/error de ' . $bebida['nombre'];

    $stmtInsert = $pdo->prepare("
        INSERT INTO movimientos_stock 
        (bebida_id, tipo_movimiento, cantidad, precio_compra_momento, precio_venta_momento, origen, nota)
        VALUES (:bebida_id, 'ENTRADA', :cantidad, :precio_compra, :precio_venta, 'MANUAL', :nota)
    ");
    $stmtInsert->execute([
        'bebida_id' => $bebida_id,
        'cantidad' => $cantidad,
        'precio_compra' => $bebida['precio_compra'],
        'precio_venta' => $bebida['precio_venta'],
        'nota' => $nota,
    ]);

    $pdo->commit();

    $nuevoStock = $bebida['stock_actual'] + $cantidad;
    echo json_encode(['exito' => true, 'nuevo_stock' => $nuevoStock]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al registrar la corrección']);
}