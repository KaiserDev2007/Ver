<?php

header("Content-Type: application/json; charset=UTF-8");

session_start();

require_once "conexion.php";

// 1. Verificar que haya iniciado sesión el administrador.
if (
    !isset($_SESSION["admin_autenticado"]) ||
    $_SESSION["admin_autenticado"] !== true
) {
    http_response_code(403);

    echo json_encode([
        "success" => false,
        "error" => "No tienes permiso para consultar los docentes."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// 2. Permitir únicamente solicitudes GET.
if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "error" => "Método no permitido."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// 3. Recibir los filtros de búsqueda.
$busqueda = isset($_GET["q"])
    ? trim((string) $_GET["q"])
    : "";

$soloActivos = isset($_GET["activos"])
    && $_GET["activos"] === "1";

try {

    // 4. Consultar los docentes registrados.
    $sql = "SELECT
                u.id_usuario,
                u.id_rol,
                r.nombre_rol AS rol,
                u.nombre,
                u.apellido,
                u.correo,
                u.usuario,
                u.estado,
                u.fecha_registro

            FROM usuarios u

            INNER JOIN roles r
                ON u.id_rol = r.id_rol

            WHERE LOWER(TRIM(r.nombre_rol))
                IN ('docente', 'profesor')";

    $params = [];

    // 5. Filtrar por estado activo si se solicita.
    if ($soloActivos) {
        $sql .= " AND LOWER(TRIM(u.estado)) = 'activo'";
    }

    // 6. Buscar por nombre, apellido, correo o usuario.
    if ($busqueda !== "") {

        $sql .= " AND (
                    u.nombre LIKE :nombre
                    OR u.apellido LIKE :apellido
                    OR u.correo LIKE :correo
                    OR u.usuario LIKE :usuario
                  )";

        $termino = "%" . $busqueda . "%";

        $params[":nombre"] = $termino;
        $params[":apellido"] = $termino;
        $params[":correo"] = $termino;
        $params[":usuario"] = $termino;
    }

    // 7. Ordenar los resultados alfabéticamente.
    $sql .= " ORDER BY
                u.apellido ASC,
                u.nombre ASC,
                u.id_usuario ASC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $docentes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 8. Enviar los resultados al JavaScript.
    echo json_encode([
        "success" => true,
        "total" => count($docentes),
        "docentes" => $docentes
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    error_log("Error al consultar docentes: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Ocurrió un error al consultar los docentes."
    ], JSON_UNESCAPED_UNICODE);
}