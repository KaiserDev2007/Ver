<?php

session_set_cookie_params([
    "httponly" => true,
    "secure" => false,
    "samesite" => "Lax"
]);

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

// Recibir datos enviados desde JavaScript
$data = json_decode(file_get_contents("php://input"));

if (
    !$data ||
    empty($data->correo) ||
    empty($data->password)
) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "Ingresa tu correo y contraseña."
    ]);

    exit;
}

$correo = trim($data->correo);
$password = $data->password;

try {

    // Buscar usuario
    $query = "
        SELECT
            u.id_usuario,
            u.id_rol,
            u.nombre,
            u.apellido,
            u.correo,
            u.contrasena,
            u.estado,
            r.nombre_rol
        FROM usuarios u
        INNER JOIN roles r ON u.id_rol = r.id_rol
        WHERE u.correo = :correo
        LIMIT 1
    ";

    $stmt = $pdo->prepare($query);

    $stmt->execute([
        ":correo" => $correo
    ]);

    $usuario = $stmt->fetch();

    if (!$usuario) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "error" => "No existe una cuenta asociada a este correo."
        ]);

        exit;
    }

    // Comprobar que la cuenta esté activa
    if ($usuario["estado"] !== "Activo") {

        http_response_code(403);

        echo json_encode([
            "success" => false,
            "error" => "Tu cuenta se encuentra inactiva o suspendida."
        ]);

        exit;
    }

    // Comprobar que tenga un rol permitido (docente o administrador)
$rolNormalizado = strtolower(trim($usuario["nombre_rol"]));
$rolesPermitidos = ["docente", "administrador"];

if (!in_array($rolNormalizado, $rolesPermitidos, true)) {

    http_response_code(403);

    echo json_encode([
        "success" => false,
        "error" => "Esta cuenta no tiene acceso a este espacio."
    ]);

    exit;
}

    // Verificar contraseña
    if (!password_verify($password, $usuario["contrasena"])) {

        http_response_code(401);

        echo json_encode([
            "success" => false,
            "error" => "Contraseña incorrecta."
        ]);

        exit;
    }

    // Renovar identificador de sesión
    session_regenerate_id(true);

    // Guardar información del docente
    $_SESSION["usuario"] = [
        "id_usuario" => $usuario["id_usuario"],
        "id_rol" => $usuario["id_rol"],
        "nombre" => $usuario["nombre"],
        "apellido" => $usuario["apellido"],
        "correo" => $usuario["correo"],
        "rol" => $usuario["nombre_rol"]
    ];

    echo json_encode([
        "success" => true,
        "message" => "Bienvenido de nuevo.",
        "usuario" => $_SESSION["usuario"]
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Error al iniciar sesión."
    ], JSON_UNESCAPED_UNICODE);

}
?>