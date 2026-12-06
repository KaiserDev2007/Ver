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

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {

    $sql = "SELECT
                l.id_libro,
                l.titulo,
                l.autor,
                l.id_categoria,
                c.nombre_categoria,
                l.id_materia,
                m.nombre_materia,
                l.descripcion,
                l.portada_ruta,
                l.archivo_ruta,
                l.archivo_nombre,
                l.formato,
                l.estado,
                l.fecha_publicacion
            FROM libros l
            LEFT JOIN categorias c
                ON l.id_categoria = c.id_categoria
            LEFT JOIN materias m
                ON l.id_materia = m.id_materia
            ORDER BY l.fecha_publicacion DESC, l.id_libro DESC";

    $stmt = $pdo->query($sql);

    $libros = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "total" => count($libros),
        "libros" => $libros
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Error al consultar los libros."
    ], JSON_UNESCAPED_UNICODE);
}