<?php
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $query = "SELECT
                id_categoria,
                nombre_categoria,
                descripcion,
                fecha_creacion
              FROM categorias
              ORDER BY nombre_categoria ASC, id_categoria ASC";

    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $categorias = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "total" => count($categorias),
        "categorias" => $categorias
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al obtener las categorías."
    ], JSON_UNESCAPED_UNICODE);
}