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
        "error" => "No tienes permiso para eliminar categorías."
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

$id = filter_var(
    $datos["id_categoria"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$id || $id < 1) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Identificador de categoría inválido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Comprobar que la categoría exista.
    $consulta = $pdo->prepare(
        "SELECT id_categoria, nombre_categoria
         FROM categorias
         WHERE id_categoria = :id"
    );

    $consulta->execute([":id" => $id]);

    $categoria = $consulta->fetch(PDO::FETCH_ASSOC);

    if (!$categoria) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "error" => "La categoría no existe."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Comprobar si existen libros asociados.
    $libros = $pdo->prepare(
        "SELECT COUNT(*)
         FROM libros
         WHERE id_categoria = :id"
    );

    $libros->execute([":id" => $id]);

    $cantidadLibros = (int)$libros->fetchColumn();

    if ($cantidadLibros > 0) {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "error" => "No puedes eliminar esta categoría porque tiene libros asociados. Primero cambia la categoría de esos libros."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Eliminar la categoría.
    $eliminar = $pdo->prepare(
        "DELETE FROM categorias
         WHERE id_categoria = :id"
    );

    $eliminar->execute([":id" => $id]);

    echo json_encode([
        "success" => true,
        "message" => "Categoría eliminada correctamente."
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log("Error al eliminar categoría: " . $e->getMessage());

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "No se pudo eliminar la categoría."
    ], JSON_UNESCAPED_UNICODE);
}