<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

if (
    empty($_SESSION["usuario"]) ||
    empty($_SESSION["usuario"]["id_usuario"])
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "error" => "Debes iniciar sesión."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {
    $idUsuario = (int) $_SESSION["usuario"]["id_usuario"];

    $sql = "SELECT
                u.id_usuario,
                u.nombre,
                u.apellido,
                u.correo,
                u.usuario,
                u.id_rol,
                r.nombre_rol AS rol,
                u.estado
            FROM usuarios u
            INNER JOIN roles r ON u.id_rol = r.id_rol
            WHERE u.id_usuario = :id_usuario
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ":id_usuario" => $idUsuario
    ]);

    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        $_SESSION = [];
        session_destroy();

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "error" => "El usuario ya no existe."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    if (
        isset($usuario["estado"]) &&
        strtolower(trim($usuario["estado"])) !== "activo"
    ) {
        $_SESSION = [];
        session_destroy();

        http_response_code(403);

        echo json_encode([
            "success" => false,
            "error" => "La cuenta no está activa."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $rol = strtolower(trim($usuario["rol"]));

    $autorizado =
        strpos($rol, "docente") !== false ||
        strpos($rol, "profesor") !== false ||
        strpos($rol, "administrador") !== false ||
        strpos($rol, "admin") !== false;

    if (!$autorizado) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "error" => "No tienes permiso para acceder a la biblioteca."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    echo json_encode([
        "success" => true,
        "usuario" => [
            "id_usuario" => $usuario["id_usuario"],
            "nombre" => $usuario["nombre"],
            "apellido" => $usuario["apellido"],
            "nombre_completo" => trim(
                $usuario["nombre"] . " " . $usuario["apellido"]
            ),
            "correo" => $usuario["correo"],
            "usuario" => $usuario["usuario"],
            "id_rol" => $usuario["id_rol"],
            "rol" => $usuario["rol"]
        ]
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Error al verificar la sesión."
    ], JSON_UNESCAPED_UNICODE);
}