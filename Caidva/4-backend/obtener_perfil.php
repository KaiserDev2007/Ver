<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

include_once 'conexion.php';

$idUsuario = $_GET["id_usuario"] ?? $_SESSION["usuario"]["id_usuario"] ?? null;
$idUsuario = filter_var($idUsuario, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1]]);

if ($idUsuario === false || $idUsuario === null) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "error" => "No hay sesión activa ni ID de usuario válido."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT
            u.id_usuario,
            u.id_rol,
            r.nombre_rol,
            u.nombre,
            u.apellido,
            u.correo,
            u.usuario,
            u.fecha_registro,
            u.estado
         FROM usuarios u
         LEFT JOIN roles r ON u.id_rol = r.id_rol
         WHERE u.id_usuario = :id_usuario
         LIMIT 1"
    );
    $stmt->execute([":id_usuario" => $idUsuario]);
    $perfil = $stmt->fetch();

    if (!$perfil) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "error" => "Usuario no encontrado."
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $preferencias = null;
    try {
        $prefStmt = $pdo->prepare("SELECT * FROM preferencias_usuario WHERE id_usuario = :id_usuario LIMIT 1");
        $prefStmt->execute([":id_usuario" => $idUsuario]);
        $preferencias = $prefStmt->fetch() ?: null;
    } catch (PDOException $e) {
        $preferencias = null;
    }

    echo json_encode([
        "success" => true,
        "usuario" => $perfil,
        "perfil" => $perfil,
        "preferencias" => $preferencias
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Error al consultar el perfil."
    ], JSON_UNESCAPED_UNICODE);
}