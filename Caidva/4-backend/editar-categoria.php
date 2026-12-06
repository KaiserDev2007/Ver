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
        "error" => "No tienes permiso para editar categorías."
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

$nombre = trim((string)($datos["nombre_categoria"] ?? ""));
$descripcion = trim((string)($datos["descripcion"] ?? ""));

if (!$id || $id < 1 || $nombre === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Debes indicar una categoría válida y su nombre."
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
    $sql = "UPDATE categorias
            SET nombre_categoria = :nombre,
                descripcion = :descripcion
            WHERE id_categoria = :id";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":nombre" => $nombre,
        ":descripcion" => $descripcion === "" ? null : $descripcion,
        ":id" => $id
    ]);

    if ($stmt->rowCount() === 0) {
        $comprobar = $pdo->prepare(
            "SELECT id_categoria
             FROM categorias
             WHERE id_categoria = :id"
        );

        $comprobar->execute([":id" => $id]);

        if (!$comprobar->fetch()) {
            http_response_code(404);
            echo json_encode([
                "success" => false,
                "error" => "La categoría no existe."
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Categoría actualizada correctamente."
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log("Error al editar categoría: " . $e->getMessage());

    if ($e->getCode() === "23000") {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "error" => "Ya existe otra categoría con ese nombre."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "No se pudo actualizar la categoría."
    ], JSON_UNESCAPED_UNICODE);
}