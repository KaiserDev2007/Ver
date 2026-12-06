<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

if ($_SERVER["REQUEST_METHOD"] !== "POST" && $_SERVER["REQUEST_METHOD"] !== "PUT") {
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

if ($idUsuario === false || $idUsuario === null) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "error" => "No se pudo identificar el usuario."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$nombre = trim((string) ($input["nombre"] ?? ""));
$apellido = trim((string) ($input["apellido"] ?? ""));
$correo = trim((string) ($input["correo"] ?? ""));
$usuarioNombre = trim((string) ($input["usuario"] ?? $input["nombre_usuario"] ?? ""));

if ($nombre === "" || $apellido === "" || $correo === "") {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Nombre, apellido y correo son obligatorios."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Ingresa un correo electrónico válido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $campos = [
        "nombre = :nombre",
        "apellido = :apellido",
        "correo = :correo"
    ];
    $params = [
        ":nombre" => $nombre,
        ":apellido" => $apellido,
        ":correo" => $correo,
        ":id_usuario" => $idUsuario
    ];

    if ($usuarioNombre !== "") {
        $campos[] = "usuario = :usuario";
        $params[":usuario"] = $usuarioNombre;
    }

    if (!empty($input["password"])) {
        if (strlen((string) $input["password"]) < 5) {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "error" => "La contraseña debe tener al menos 5 caracteres."
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $campos[] = "contrasena = :contrasena";
        $params[":contrasena"] = password_hash((string) $input["password"], PASSWORD_DEFAULT);
    }

    $sql = "UPDATE usuarios SET " . implode(", ", $campos) . " WHERE id_usuario = :id_usuario";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    if (isset($_SESSION["usuario"]) && (int) $_SESSION["usuario"]["id_usuario"] === (int) $idUsuario) {
        $_SESSION["usuario"]["nombre"] = $nombre;
        $_SESSION["usuario"]["apellido"] = $apellido;
        $_SESSION["usuario"]["correo"] = $correo;
        if ($usuarioNombre !== "") {
            $_SESSION["usuario"]["usuario"] = $usuarioNombre;
        }
    }

    echo json_encode([
        "success" => true,
        "message" => "Perfil actualizado correctamente."
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());

    if ($e->getCode() === "23000") {
        http_response_code(409);
        echo json_encode([
            "success" => false,
            "error" => "Ese correo o nombre de usuario ya está en uso."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al actualizar el perfil."
    ], JSON_UNESCAPED_UNICODE);
}