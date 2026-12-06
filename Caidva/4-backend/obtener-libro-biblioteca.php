<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "conexion.php";

// Comprobar que exista una sesión iniciada.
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

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

try {
    // Verificar el rol directamente en la base de datos.
    $idUsuario = (int) $_SESSION["usuario"]["id_usuario"];

    $sqlRol = "SELECT r.nombre_rol, u.estado
               FROM usuarios u
               INNER JOIN roles r ON u.id_rol = r.id_rol
               WHERE u.id_usuario = :id_usuario
               LIMIT 1";

    $stmtRol = $pdo->prepare($sqlRol);
    $stmtRol->execute([
        ":id_usuario" => $idUsuario
    ]);

    $datosUsuario = $stmtRol->fetch(PDO::FETCH_ASSOC);

    if (!$datosUsuario) {
        http_response_code(401);

        echo json_encode([
            "success" => false,
            "error" => "Usuario no encontrado."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    if (
        isset($datosUsuario["estado"]) &&
        strtolower(trim($datosUsuario["estado"])) !== "activo"
    ) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "error" => "La cuenta no está activa."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    $rol = strtolower(trim($datosUsuario["nombre_rol"]));

    $autorizado =
        strpos($rol, "docente") !== false ||
        strpos($rol, "profesor") !== false ||
        strpos($rol, "administrador") !== false ||
        strpos($rol, "admin") !== false;

    if (!$autorizado) {
        http_response_code(403);

        echo json_encode([
            "success" => false,
            "error" => "No tienes permiso para consultar los libros."
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Consultar libros publicados.
    $sql = "SELECT
                l.id_libro,
                l.titulo,
                l.autor,
                l.id_categoria,
                c.nombre_categoria,
                l.id_materia,
                m.nombre_materia,
                l.descripcion,
                l.portada_ruta,
                l.archivo_ruta,
                l.archivo_nombre,
                l.formato,
                l.estado,
                l.fecha_publicacion
            FROM libros l
            LEFT JOIN categorias c
                ON l.id_categoria = c.id_categoria
            LEFT JOIN materias m
                ON l.id_materia = m.id_materia
            WHERE LOWER(TRIM(l.estado)) = 'publicado'
            ORDER BY l.fecha_publicacion DESC, l.id_libro DESC";

    $stmt = $pdo->query($sql);
    $libros = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "total" => count($libros),
        "libros" => $libros
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Error al consultar los libros de la biblioteca."
    ], JSON_UNESCAPED_UNICODE);
}