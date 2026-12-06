<?php

header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

$data = json_decode(file_get_contents("php://input"));

if (
    !$data ||
    empty($data->nombre) ||
    empty($data->apellido) ||
    empty($data->nombre_usuario) ||
    empty($data->correo) ||
    empty($data->password)
) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "Completa todos los campos obligatorios."
    ]);

    exit;
}

$nombre = trim($data->nombre);
$apellido = trim($data->apellido);
$usuario = trim($data->nombre_usuario);
$correo = trim($data->correo);
$password = $data->password;

if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "Ingresa un correo electrónico válido."
    ]);

    exit;
}

if (strlen($password) < 5) {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "La contraseña debe tener al menos 5 caracteres."
    ]);

    exit;
}

$contrasena_hash = password_hash($password, PASSWORD_DEFAULT);
$id_rol = 5;
$estado = 'Activo';

try {
    $query = "INSERT INTO usuarios
        (
            id_rol,
            nombre,
            apellido,
            correo,
            usuario,
            contrasena,
            estado
        )
        VALUES
        (
            :id_rol,
            :nombre,
            :apellido,
            :correo,
            :usuario,
            :contrasena,
            :estado
        )";

    $stmt = $pdo->prepare($query);

    $stmt->execute([
        ":id_rol" => $id_rol,
        ":nombre" => $nombre,
        ":apellido" => $apellido,
        ":correo" => $correo,
        ":usuario" => $usuario,
        ":contrasena" => $contrasena_hash,
        ":estado" => $estado
    ]);

    echo json_encode([
        "success" => true,
        "message" => "¡Registro exitoso! Ya puedes iniciar sesión."
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());

    if ($e->getCode() === "23000") {
        http_response_code(409);

        echo json_encode([
            "success" => false,
            "error" => "El correo o el nombre de usuario ya están registrados."
        ]);
    } else {
        http_response_code(500);

        echo json_encode([
            "success" => false,
            "error" => "Ocurrió un error al registrar el usuario."
        ]);
    }
}
?>