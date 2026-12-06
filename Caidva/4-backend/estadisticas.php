<?php

header("Content-Type: application/json; charset=UTF-8");

session_start();

require_once "conexion.php";

try {

    // Comprobar que sea una sesión administrativa
    if (
        !isset($_SESSION["admin_autenticado"]) ||
        $_SESSION["admin_autenticado"] !== true ||
        !isset($_SESSION["usuario"]["rol"]) ||
        !in_array(
            strtolower(trim($_SESSION["usuario"]["rol"])),
            ["administrador", "admin"],
            true
        )
    ) {

        http_response_code(403);

        echo json_encode([
            "ok" => false,
            "mensaje" => "No tienes permiso para consultar estas estadísticas."
        ]);

        exit;
    }

    // Total de libros publicados
    $consultaLibros = $pdo->prepare("
        SELECT COUNT(*)
        FROM libros
        WHERE estado = 'Publicado'
    ");

    $consultaLibros->execute();

    $libros = $consultaLibros->fetchColumn();


    // Total de docentes registrados
    $consultaDocentes = $pdo->prepare("
        SELECT COUNT(*)
        FROM usuarios u
        INNER JOIN roles r ON u.id_rol = r.id_rol
        WHERE LOWER(TRIM(r.nombre_rol)) = 'docente'
    ");

    $consultaDocentes->execute();

    $docentes = $consultaDocentes->fetchColumn();


    // Total de categorías
    $consultaCategorias = $pdo->prepare("
        SELECT COUNT(*)
        FROM categorias
    ");

    $consultaCategorias->execute();

    $categorias = $consultaCategorias->fetchColumn();


    // Enviar resultados al JavaScript
    echo json_encode([
        "ok" => true,
        "libros" => (int) $libros,
        "docentes" => (int) $docentes,
        "categorias" => (int) $categorias
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    error_log($e->getMessage());

    http_response_code(500);

    echo json_encode([
        "ok" => false,
        "mensaje" => "No se pudieron cargar las estadísticas."
    ], JSON_UNESCAPED_UNICODE);

}
?>