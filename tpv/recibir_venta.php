<?php
// tpv/recibir_venta.php

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

function obtenerClaveApi() {
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (isset($headers['Authorization'])) {
            return str_replace('Bearer ', '', $headers['Authorization']);
        }
    }
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        return str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
    }
    return '';
}

$claveRecibida = obtenerClaveApi();

if ($claveRecibida !== TPV_API_KEY) {
    http_response_code(401);
    echo json_encode(['exito' => false, 'mensaje' => 'No autorizado']);
    exit;
}

$datosRecibidos = json_decode(file_get_contents('php://input'), true);

if (!$datosRecibidos || !isset($datosRecibidos['productos']) || !is_array($datosRecibidos['productos'])) {
    http_response_code(400);
    echo json_encode(['exito' => false, 'mensaje' => 'JSON inválido']);
    exit;
}

$ticket_id = $datosRecibidos['ticket_id'] ?? 'SIN_ID';
$productos = $datosRecibidos['productos'];

try {
    $stmtDuplicado = $pdo->prepare("SELECT COUNT(*) FROM movimientos_stock WHERE ticket_id = :ticket_id");
    $stmtDuplicado->execute(['ticket_id' => $ticket_id]);
    if ($stmtDuplicado->fetchColumn() > 0) {
        http_response_code(409);
        echo json_encode(['exito' => false, 'mensaje' => 'Este ticket ya fue procesado anteriormente']);
        exit;
    }

    $pdo->beginTransaction();

    $procesados = [];
    $ignorados = [];

    foreach ($productos as $producto) {
        $cantidad = filter_var($producto['cantidad'] ?? null, FILTER_VALIDATE_INT);

        if (!$cantidad || $cantidad < 1) {
            continue;
        }

        // CASO 1: viene con "formato_id" -> bebida fraccionada (Caña, Copa, etc.)
        if (isset($producto['formato_id'])) {
            $formato_id = filter_var($producto['formato_id'], FILTER_VALIDATE_INT);

            $stmt = $pdo->prepare("
                SELECT f.bebida_id, f.ml_por_formato, f.precio_venta, b.precio_compra, b.capacidad_total_ml, b.stock_actual
                FROM formatos_venta f
                JOIN bebidas b ON b.id = f.bebida_id
                WHERE f.id = :formato_id AND f.activo = 1
                FOR UPDATE
            ");
            $stmt->execute(['formato_id' => $formato_id]);
            $formato = $stmt->fetch();

            if (!$formato) {
                $ignorados[] = "formato_id={$formato_id}";
                continue;
            }

            $mlNecesarios = $formato['ml_por_formato'] * $cantidad;

            if ($formato['stock_actual'] < $mlNecesarios) {
                $pdo->rollBack();
                http_response_code(409);
                echo json_encode([
                    'exito' => false,
                    'mensaje' => "Stock insuficiente para el formato_id={$formato_id}. Ticket cancelado."
                ]);
                exit;
            }

            $precioCompraProporcional = ($formato['precio_compra'] / $formato['capacidad_total_ml']) * $formato['ml_por_formato'];

            $stmtUpdate = $pdo->prepare("UPDATE bebidas SET stock_actual = stock_actual - :ml WHERE id = :id");
            $stmtUpdate->execute(['ml' => $mlNecesarios, 'id' => $formato['bebida_id']]);

            $stmtInsert = $pdo->prepare("
                INSERT INTO movimientos_stock 
                (bebida_id, tipo_movimiento, cantidad, precio_compra_momento, precio_venta_momento, origen, ticket_id)
                VALUES (:bebida_id, 'SALIDA', :cantidad, :precio_compra, :precio_venta, 'TPV', :ticket_id)
            ");
            $stmtInsert->execute([
                'bebida_id' => $formato['bebida_id'],
                'cantidad' => $mlNecesarios,
                'precio_compra' => $precioCompraProporcional,
                'precio_venta' => $formato['precio_venta'],
                'ticket_id' => $ticket_id,
            ]);

            $procesados[] = ['formato_id' => $formato_id, 'cantidad' => $cantidad];
            continue;
        }

        // CASO 2: viene con "id" -> bebida simple por unidad
        $id = filter_var($producto['id'] ?? null, FILTER_VALIDATE_INT);

        if (!$id) {
            continue;
        }

        $stmt = $pdo->prepare("SELECT precio_compra, precio_venta, stock_actual FROM bebidas WHERE id = :id AND activo = 1 FOR UPDATE");
        $stmt->execute(['id' => $id]);
        $bebida = $stmt->fetch();

        if (!$bebida) {
            $ignorados[] = $id;
            continue;
        }

        if ($bebida['stock_actual'] < $cantidad) {
            $pdo->rollBack();
            http_response_code(409);
            echo json_encode([
                'exito' => false,
                'mensaje' => "Stock insuficiente para la bebida id={$id}. Ticket cancelado."
            ]);
            exit;
        }

        $stmtUpdate = $pdo->prepare("UPDATE bebidas SET stock_actual = stock_actual - :cantidad WHERE id = :id");
        $stmtUpdate->execute(['cantidad' => $cantidad, 'id' => $id]);

        $stmtInsert = $pdo->prepare("
            INSERT INTO movimientos_stock 
            (bebida_id, tipo_movimiento, cantidad, precio_compra_momento, precio_venta_momento, origen, ticket_id)
            VALUES (:bebida_id, 'SALIDA', :cantidad, :precio_compra, :precio_venta, 'TPV', :ticket_id)
        ");
        $stmtInsert->execute([
            'bebida_id' => $id,
            'cantidad' => $cantidad,
            'precio_compra' => $bebida['precio_compra'],
            'precio_venta' => $bebida['precio_venta'],
            'ticket_id' => $ticket_id,
        ]);

        $procesados[] = ['id' => $id, 'cantidad' => $cantidad];
    }

    $pdo->commit();

    echo json_encode([
        'exito' => true,
        'ticket_id' => $ticket_id,
        'procesados' => $procesados,
        'ignorados' => $ignorados,
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al procesar el ticket']);
}