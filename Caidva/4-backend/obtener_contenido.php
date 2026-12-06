<?php
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

$idLibro = filter_var(
    $_GET["id_libro"] ?? $_GET["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($idLibro === false || $idLibro === null) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Debes proporcionar un ID de libro válido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmtLibro = $pdo->prepare(
        "SELECT
            l.*,
            c.nombre_categoria,
            m.nombre_materia
         FROM libros l
         LEFT JOIN categorias c ON l.id_categoria = c.id_categoria
         LEFT JOIN materias m ON l.id_materia = m.id_materia
         WHERE l.id_libro = :id_libro
         LIMIT 1"
    );
    $stmtLibro->execute([":id_libro" => $idLibro]);
    $libro = $stmtLibro->fetch();

    if (!$libro) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "error" => "El libro no existe."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $secciones = [];
    try {
        $stmtSec = $pdo->prepare(
            "SELECT *
             FROM libro_secciones
             WHERE id_libro = :id_libro
             ORDER BY numero_orden ASC, id_seccion ASC"
        );
        $stmtSec->execute([":id_libro" => $idLibro]);
        $secciones = $stmtSec->fetchAll();
    } catch (PDOException $e) {
        $secciones = [];
    }

    $textoPlano = null;
    if (!empty($libro["archivo_ruta"])) {
        $baseDir = realpath(__DIR__ . "/..");
        $rel = ltrim(str_replace(["/", "\\"], DIRECTORY_SEPARATOR, (string) $libro["archivo_ruta"]), DIRECTORY_SEPARATOR);
        $fullPath = $baseDir ? realpath($baseDir . DIRECTORY_SEPARATOR . $rel) : false;

        if ($fullPath !== false && strpos($fullPath, $baseDir) === 0 && is_file($fullPath)) {
            $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
            if ($ext === "txt") {
                $textoPlano = file_get_contents($fullPath);
            }
        }
    }

    echo json_encode([
        "success" => true,
        "libro" => $libro,
        "secciones" => $secciones,
        "contenido_texto" => $textoPlano
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al obtener el contenido del libro."
    ], JSON_UNESCAPED_UNICODE);
}