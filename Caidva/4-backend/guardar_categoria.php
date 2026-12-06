<?php
header("Content-Type: application/json; charset=UTF-8");

session_start();

if (
    !isset($_SESSION["admin_autenticado"]) ||
    $_SESSION["admin_autenticado"] !== true
) {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "error" => "No tienes permiso para registrar categorías."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once "conexion.php";

$datos = json_decode(file_get_contents("php://input"), true);

$nombre = trim((string)($datos["nombre_categoria"] ?? ""));

if ($nombre === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "El nombre de la categoría es obligatorio."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strlen($nombre, "UTF-8") > 100) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "El nombre no puede superar los 100 caracteres."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $sql = "INSERT INTO categorias (nombre_categoria)
            VALUES (:nombre)";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([":nombre" => $nombre]);

    $id = (int)$pdo->lastInsertId();

    $consulta = $pdo->prepare(
        "SELECT id_categoria, nombre_categoria, descripcion, fecha_creacion
         FROM categorias
         WHERE id_categoria = :id"
    );

    $consulta->execute([":id" => $id]);

    $categoria = $consulta->fetch(PDO::FETCH_ASSOC);

    http_response_code(201);
    echo json_encode([
        "success" => true,
        "message" => "Categoría registrada correctamente.",
        "categoria" => $categoria
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log("Error al guardar categoría: " . $e->getMessage());

    if ($e->getCode() === "23000") {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "error" => "Ya existe una categoría con ese nombre."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "No se pudo guardar la categoría."
    ], JSON_UNESCAPED_UNICODE);
}