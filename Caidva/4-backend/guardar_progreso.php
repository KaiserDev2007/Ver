<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$rawInput = file_get_contents("php://input");
$jsonData = json_decode($rawInput, true);
$input = is_array($jsonData) ? $jsonData : $_POST;

$idUsuario = $_SESSION["usuario"]["id_usuario"] ?? $input["id_usuario"] ?? null;
$idUsuario = filter_var($idUsuario, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

$idLibro = filter_var($input["id_libro"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);
$numeroOrden = filter_var(
    $input["numero_orden"] ?? $input["seccion"] ?? $input["id_seccion"] ?? 1,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 0]]
);
$porcentaje = isset($input["porcentaje"]) ? (float) $input["porcentaje"] : 0.0;
$nota = trim((string) ($input["nota"] ?? $input["posicion"] ?? ""));

if ($idUsuario === false || $idUsuario === null || $idLibro === false || $idLibro === null) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Faltan datos válidos de usuario o libro."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $checkStmt = $pdo->prepare(
        "SELECT id_marcador
         FROM marcadores_lectura
         WHERE id_usuario = :id_usuario AND id_libro = :id_libro
         LIMIT 1"
    );
    $checkStmt->execute([
        ":id_usuario" => $idUsuario,
        ":id_libro" => $idLibro
    ]);
    $existente = $checkStmt->fetch();

    if ($existente) {
        $upd = $pdo->prepare(
            "UPDATE marcadores_lectura
             SET numero_orden = :numero_orden,
                 porcentaje = :porcentaje,
                 nota = :nota,
                 fecha_actualizacion = NOW()
             WHERE id_marcador = :id_marcador"
        );
        $upd->execute([
            ":numero_orden" => $numeroOrden ?: 1,
            ":porcentaje" => $porcentaje,
            ":nota" => $nota,
            ":id_marcador" => $existente["id_marcador"]
        ]);
    } else {
        $ins = $pdo->prepare(
            "INSERT INTO marcadores_lectura
                (id_usuario, id_libro, numero_orden, porcentaje, nota, fecha_actualizacion)
             VALUES
                (:id_usuario, :id_libro, :numero_orden, :porcentaje, :nota, NOW())"
        );
        $ins->execute([
            ":id_usuario" => $idUsuario,
            ":id_libro" => $idLibro,
            ":numero_orden" => $numeroOrden ?: 1,
            ":porcentaje" => $porcentaje,
            ":nota" => $nota
        ]);
    }

    echo json_encode([
        "success" => true,
        "message" => "Progreso de lectura guardado.",
        "progreso" => [
            "id_usuario" => (int) $idUsuario,
            "id_libro" => (int) $idLibro,
            "numero_orden" => (int) ($numeroOrden ?: 1),
            "porcentaje" => $porcentaje,
            "nota" => $nota
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al guardar el progreso de lectura."
    ], JSON_UNESCAPED_UNICODE);
}