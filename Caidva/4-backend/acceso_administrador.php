<?php

session_set_cookie_params([
    "httponly" => true,
    "secure" => false,
    "samesite" => "Lax"
]);

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

// Solo permitir solicitudes POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ]);

    exit;
}

// Recibir contraseña
$password = $_POST["password"] ?? "";

if (trim($password) === "") {
    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => "Debes ingresar la contraseña maestra."
    ]);

    exit;
}

try {

    // Buscar una cuenta con rol de administrador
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
        WHERE LOWER(TRIM(r.nombre_rol))
        IN ('administrador', 'admin')
        LIMIT 1
    ";

    $stmt = $pdo->prepare($query);
    $stmt->execute();

    $admin = $stmt->fetch();

    if (!$admin) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "error" => "No existe una cuenta de administrador configurada."
        ]);

        exit;
    }

    // Verificar estado de la cuenta
    if ($admin["estado"] !== "Activo") {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "error" => "La cuenta de administrador no está activa."
        ]);

        exit;
    }

    // Verificar contraseña
    if (!password_verify($password, $admin["contrasena"])) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "error" => "Contraseña maestra incorrecta."
        ]);

        exit;
    }

    // Crear nueva sesión segura
    session_regenerate_id(true);

    $_SESSION["usuario"] = [
        "id_usuario" => $admin["id_usuario"],
        "id_rol" => $admin["id_rol"],
        "nombre" => $admin["nombre"],
        "apellido" => $admin["apellido"],
        "correo" => $admin["correo"],
        "rol" => $admin["nombre_rol"]
    ];

    $_SESSION["admin_autenticado"] = true;

    echo json_encode([
        "success" => true,
        "message" => "Acceso administrativo concedido."
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Error al verificar el acceso administrativo."
    ], JSON_UNESCAPED_UNICODE);

}
?>