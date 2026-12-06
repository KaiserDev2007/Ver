<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

$idUsuario = $_GET["id_usuario"] ?? $_SESSION["usuario"]["id_usuario"] ?? null;
$idUsuario = filter_var($idUsuario, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

$idLibro = filter_var($_GET["id_libro"] ?? null, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

if ($idUsuario === false || $idUsuario === null || $idLibro === false || $idLibro === null) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Debes proporcionar id_usuario (o tener sesión activa) y id_libro."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT
            m.*,
            s.titulo_seccion
         FROM marcadores_lectura m
         LEFT JOIN libro_secciones s
            ON s.id_libro = m.id_libro AND s.numero_orden = m.numero_orden
         WHERE m.id_usuario = :id_usuario AND m.id_libro = :id_libro
         LIMIT 1"
    );
    $stmt->execute([
        ":id_usuario" => $idUsuario,
        ":id_libro" => $idLibro
    ]);
    $progreso = $stmt->fetch();

    echo json_encode([
        "success" => true,
        "progreso" => $progreso ?: null
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al recuperar el progreso de lectura."
    ], JSON_UNESCAPED_UNICODE);
}