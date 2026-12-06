<?php
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

$termino = trim((string) ($_GET["q"] ?? $_GET["busqueda"] ?? $_GET["termino"] ?? ""));

try {
    if ($termino === "") {
        $stmt = $pdo->prepare(
            "SELECT
                l.*,
                c.nombre_categoria,
                m.nombre_materia
             FROM libros l
             LEFT JOIN categorias c ON l.id_categoria = c.id_categoria
             LEFT JOIN materias m ON l.id_materia = m.id_materia
             ORDER BY l.titulo ASC"
        );
        $stmt->execute();
    } else {
        $like = "%" . $termino . "%";
        $stmt = $pdo->prepare(
            "SELECT DISTINCT
                l.*,
                c.nombre_categoria,
                m.nombre_materia
             FROM libros l
             LEFT JOIN categorias c ON l.id_categoria = c.id_categoria
             LEFT JOIN materias m ON l.id_materia = m.id_materia
             WHERE l.titulo LIKE :q1
                OR COALESCE(l.autor, '') LIKE :q2
                OR COALESCE(l.descripcion, '') LIKE :q3
                OR COALESCE(l.formato, '') LIKE :q4
                OR COALESCE(c.nombre_categoria, '') LIKE :q5
                OR COALESCE(m.nombre_materia, '') LIKE :q6
             ORDER BY l.titulo ASC"
        );
        $stmt->execute([
            ":q1" => $like,
            ":q2" => $like,
            ":q3" => $like,
            ":q4" => $like,
            ":q5" => $like,
            ":q6" => $like
        ]);
    }

    $libros = $stmt->fetchAll();

    echo json_encode([
        "success" => true,
        "termino" => $termino,
        "total" => count($libros),
        "libros" => $libros
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al buscar libros."
    ], JSON_UNESCAPED_UNICODE);
}