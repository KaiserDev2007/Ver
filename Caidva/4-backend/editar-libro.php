<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

if (empty($_SESSION["admin_autenticado"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "error" => "Debes iniciar sesión como administrador."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

require_once "conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "Los datos enviados no son válidos."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$idLibro = filter_var(
    $data["id_libro"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

$titulo = trim($data["titulo"] ?? "");
$autor = trim($data["autor"] ?? "");
$descripcion = trim($data["descripcion"] ?? "");

$idCategoria = filter_var(
    $data["id_categoria"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$idLibro || !$idCategoria || $titulo === "" || $autor === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "Completa correctamente el título, autor y categoría."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    // Comprobar que el libro exista.
    $buscar = $pdo->prepare(
        "SELECT id_libro FROM libros WHERE id_libro = :id LIMIT 1"
    );

    $buscar->execute([
        ":id" => $idLibro
    ]);

    if (!$buscar->fetch()) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "error" => "El libro que deseas editar no existe."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Comprobar que la categoría exista.
    $categoria = $pdo->prepare(
        "SELECT id_categoria
         FROM categorias
         WHERE id_categoria = :id
         LIMIT 1"
    );

    $categoria->execute([
        ":id" => $idCategoria
    ]);

    if (!$categoria->fetch()) {
        http_response_code(400);

        echo json_encode([
            "success" => false,
            "error" => "La categoría seleccionada no existe."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Actualizar los datos del libro.
    $sql = "UPDATE libros
            SET titulo = :titulo,
                autor = :autor,
                id_categoria = :id_categoria,
                descripcion = :descripcion
            WHERE id_libro = :id_libro";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":titulo" => $titulo,
        ":autor" => $autor,
        ":id_categoria" => $idCategoria,
        ":descripcion" => $descripcion !== "" ? $descripcion : null,
        ":id_libro" => $idLibro
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Libro actualizado correctamente."
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Ocurrió un error al actualizar el libro."
    ], JSON_UNESCAPED_UNICODE);
}