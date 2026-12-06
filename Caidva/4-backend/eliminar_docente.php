<?php
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST" && $_SERVER["REQUEST_METHOD"] !== "DELETE") {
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

$idUsuario = filter_var(
    $input["id_usuario"] ?? $input["id"] ?? $_GET["id_usuario"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if ($idUsuario === false || $idUsuario === null) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Debes indicar un ID de docente válido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $buscar = $pdo->prepare(
        "SELECT id_usuario, id_rol, nombre, apellido
         FROM usuarios
         WHERE id_usuario = :id_usuario
         LIMIT 1"
    );
    $buscar->execute([":id_usuario" => $idUsuario]);
    $usuario = $buscar->fetch();

    if (!$usuario) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "error" => "El usuario indicado no existe."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!in_array((int) $usuario["id_rol"], [2, 5], true)) {
        http_response_code(400);
        echo json_encode([
            "success" => false,
            "error" => "El usuario seleccionado no tiene rol de docente."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Dar de baja marcando estado Inactivo (o eliminar si se solicita explícitamente)
    $bajaFisica = filter_var($input["fisica"] ?? false, FILTER_VALIDATE_BOOLEAN);

    if ($bajaFisica) {
        $stmt = $pdo->prepare("DELETE FROM usuarios WHERE id_usuario = :id_usuario");
        $stmt->execute([":id_usuario" => $idUsuario]);
        $mensaje = "Cuenta de docente eliminada correctamente.";
    } else {
        $stmt = $pdo->prepare("UPDATE usuarios SET estado = 'Inactivo' WHERE id_usuario = :id_usuario");
        $stmt->execute([":id_usuario" => $idUsuario]);
        $mensaje = "Cuenta de docente dada de baja correctamente.";
    }

    echo json_encode([
        "success" => true,
        "message" => $mensaje,
        "id_usuario" => (int) $idUsuario
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al dar de baja al docente."
    ], JSON_UNESCAPED_UNICODE);
}