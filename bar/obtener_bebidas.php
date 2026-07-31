<?php

header('Content-Type: application/json');
require_once __DIR__ . '/../config_DATABASE/conexion.php';

try {
    $stmt = $pdo->query("SELECT id, nombre, precio_compra FROM bebidas WHERE activo = 1 ORDER BY nombre");
    $bebidas = $stmt->fetchAll();

    echo json_encode(['exito' => true, 'bebidas' => $bebidas]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['exito' => false, 'mensaje' => 'Error al obtener las bebidas']);
}