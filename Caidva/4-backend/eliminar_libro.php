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

$idLibro = filter_var(
    $data["id_libro"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$idLibro) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "El ID del libro no es válido."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Eliminar archivos únicamente si están dentro del proyecto.
function eliminarArchivoSeguro($ruta, $raizProyecto)
{
    if (empty($ruta)) {
        return;
    }

    $ruta = str_replace("\\", "/", $ruta);
    $ruta = ltrim($ruta, "/");

    $posiblesRutas = [
        $raizProyecto . DIRECTORY_SEPARATOR .
            str_replace("/", DIRECTORY_SEPARATOR, $ruta),

        _DIR_ . DIRECTORY_SEPARATOR .
            str_replace("/", DIRECTORY_SEPARATOR, $ruta)
    ];

    foreach ($posiblesRutas as $posible) {

        $archivoReal = realpath($posible);

        if (
            $archivoReal !== false &&
            strpos($archivoReal, $raizProyecto . DIRECTORY_SEPARATOR) === 0 &&
            is_file($archivoReal)
        ) {
            unlink($archivoReal);
            return;
        }
    }
}

try {

    $buscar = $pdo->prepare(
        "SELECT id_libro, titulo, portada_ruta, archivo_ruta
         FROM libros
         WHERE id_libro = :id
         LIMIT 1"
    );

    $buscar->execute([
        ":id" => $idLibro
    ]);

    $libro = $buscar->fetch();

    if (!$libro) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "error" => "El libro no existe."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $pdo->beginTransaction();

    // Eliminar registros relacionados, si esas tablas existen.
    $tablasRelacionadas = [
        "libro_secciones",
        "marcadores_lectura",
        "historial_lectura"
    ];

    foreach ($tablasRelacionadas as $tabla) {

        try {
            $eliminarRelacionado = $pdo->prepare(
                "DELETE FROM $tabla WHERE id_libro = :id"
            );

            $eliminarRelacionado->execute([
                ":id" => $idLibro
            ]);

        } catch (PDOException $e) {

            // Ignorar solamente si la tabla o la columna no existen.
            if (
                $e->getCode() !== "42S02" &&
                $e->getCode() !== "42S22"
            ) {
                throw $e;
            }
        }
    }

    $eliminar = $pdo->prepare(
        "DELETE FROM libros WHERE id_libro = :id"
    );

    $eliminar->execute([
        ":id" => $idLibro
    ]);

    $pdo->commit();

    // Eliminar portada y documento después de confirmar la operación.
    $raizProyecto = realpath(_DIR_ . "/..");

    if ($raizProyecto !== false) {
        eliminarArchivoSeguro($libro["portada_ruta"], $raizProyecto);
        eliminarArchivoSeguro($libro["archivo_ruta"], $raizProyecto);
    }

    echo json_encode([
        "success" => true,
        "message" => "Libro eliminado correctamente.",
        "id_libro" => (int) $idLibro
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "No se pudo eliminar el libro. Comprueba si tiene registros relacionados."
    ], JSON_UNESCAPED_UNICODE);
}