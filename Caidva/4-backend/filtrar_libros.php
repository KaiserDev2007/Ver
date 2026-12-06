<?php
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

$idCategoria = filter_var($_GET["id_categoria"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$categoriaTexto = trim((string) ($_GET["categoria"] ?? ""));
$idMateria = filter_var($_GET["id_materia"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$formato = strtolower(trim((string) ($_GET["formato"] ?? "")));
$busqueda = trim((string) ($_GET["q"] ?? $_GET["busqueda"] ?? ""));
$orden = strtolower(trim((string) ($_GET["orden"] ?? $_GET["ordenar"] ?? "az")));

$where = [];
$params = [];

if ($idCategoria !== false && $idCategoria !== null) {
    $where[] = "l.id_categoria = :id_categoria";
    $params[":id_categoria"] = $idCategoria;
} elseif ($categoriaTexto !== "") {
    $where[] = "LOWER(COALESCE(c.nombre_categoria, '')) = LOWER(:categoria_texto)";
    $params[":categoria_texto"] = $categoriaTexto;
}

if ($idMateria !== false && $idMateria !== null) {
    $where[] = "l.id_materia = :id_materia";
    $params[":id_materia"] = $idMateria;
}

if ($formato !== "") {
    $where[] = "LOWER(COALESCE(l.formato, '')) = :formato";
    $params[":formato"] = $formato;
}

if ($busqueda !== "") {
    $like = "%" . $busqueda . "%";
    $where[] = "(l.titulo LIKE :b1 OR COALESCE(l.autor, '') LIKE :b2 OR COALESCE(l.descripcion, '') LIKE :b3)";
    $params[":b1"] = $like;
    $params[":b2"] = $like;
    $params[":b3"] = $like;
}

$orderBy = match ($orden) {
    "za" => "l.titulo DESC, l.id_libro DESC",
    "recientes" => "l.id_libro DESC",
    default => "l.titulo ASC, l.id_libro ASC"
};

try {
    $sql = "SELECT
                l.*,
                c.nombre_categoria,
                m.nombre_materia
            FROM libros l
            LEFT JOIN categorias c ON l.id_categoria = c.id_categoria
            LEFT JOIN materias m ON l.id_materia = m.id_materia";

    if (!empty($where)) {
        $sql .= " WHERE " . implode(" AND ", $where);
    }

    $sql .= " ORDER BY {$orderBy}";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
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
        "error" => "Error al filtrar libros."
    ], JSON_UNESCAPED_UNICODE);
}