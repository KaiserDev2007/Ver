<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

// Responder siempre en formato JSON
function responder($success, $message, $status = 200) {

    http_response_code($status);

    echo json_encode([
        "success" => $success,
        $success ? "message" : "error" => $message
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

// Solo se permite POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    responder(false, "Método no permitido.", 405);
}

// Verificar sesión administrativa
if (
    empty($_SESSION["admin_autenticado"]) ||
    $_SESSION["admin_autenticado"] !== true
) {
    responder(false, "Debes iniciar sesión como administrador.", 401);
}

// Conectar con la base de datos
require_once _DIR_ . "/conexion.php";

// Obtener información del formulario
$titulo = trim($_POST["titulo"] ?? "");
$autor = trim($_POST["autor"] ?? "");

$id_categoria = filter_var(
    $_POST["id_categoria"] ?? null,
    FILTER_VALIDATE_INT
);

$descripcion = trim($_POST["descripcion"] ?? "");

// Validar campos
if (
    $titulo === "" ||
    $autor === "" ||
    !$id_categoria ||
    $id_categoria < 1
) {
    responder(
        false,
        "Completa correctamente el título, autor y categoría.",
        400
    );
}

if (
    mb_strlen($titulo) > 200 ||
    mb_strlen($autor) > 150
) {
    responder(
        false,
        "El título o el autor superan la longitud permitida.",
        400
    );
}

// Comprobar archivos
if (
    !isset($_FILES["portada"]) ||
    !isset($_FILES["archivo"])
) {
    responder(
        false,
        "Debes seleccionar la portada y el archivo del libro.",
        400
    );
}

$portada = $_FILES["portada"];
$archivo = $_FILES["archivo"];

// Comprobar errores de subida
if (
    $portada["error"] !== UPLOAD_ERR_OK ||
    $archivo["error"] !== UPLOAD_ERR_OK
) {
    responder(
        false,
        "Ocurrió un problema al subir los archivos.",
        400
    );
}

// Límites de tamaño
$maxPortada = 5 * 1024 * 1024;
$maxLibro = 30 * 1024 * 1024;

if ($portada["size"] > $maxPortada) {
    responder(false, "La portada supera el límite de 5 MB.", 400);
}

if ($archivo["size"] > $maxLibro) {
    responder(false, "El libro supera el límite de 30 MB.", 400);
}

// Validar extensiones
$extensionPortada = strtolower(
    pathinfo($portada["name"], PATHINFO_EXTENSION)
);

$extensionLibro = strtolower(
    pathinfo($archivo["name"], PATHINFO_EXTENSION)
);

$extensionesPortada = ["jpg", "jpeg", "png", "webp"];
$extensionesLibro = ["pdf", "txt", "docx", "epub"];

if (!in_array($extensionPortada, $extensionesPortada, true)) {
    responder(false, "Formato de portada no permitido.", 400);
}

if (!in_array($extensionLibro, $extensionesLibro, true)) {
    responder(false, "Formato de libro no permitido.", 400);
}

// Validar el contenido real de los archivos
$finfo = finfo_open(FILEINFO_MIME_TYPE);

if ($finfo === false) {
    responder(false, "No se pudo validar el tipo de los archivos.", 500);
}

$mimePortada = finfo_file($finfo, $portada["tmp_name"]);
$mimeLibro = finfo_file($finfo, $archivo["tmp_name"]);

finfo_close($finfo);

$mimesPortada = [
    "jpg" => ["image/jpeg"],
    "jpeg" => ["image/jpeg"],
    "png" => ["image/png"],
    "webp" => ["image/webp"]
];

$mimesLibro = [
    "pdf" => ["application/pdf"],
    "txt" => ["text/plain", "application/octet-stream"],
    "docx" => [
        "application/vnd.openxmlformats-officedocument.wordprocessingml.document",
        "application/zip",
        "application/octet-stream"
    ],
    "epub" => [
        "application/epub+zip",
        "application/zip",
        "application/octet-stream"
    ]
];

if (
    !in_array(
        $mimePortada,
        $mimesPortada[$extensionPortada],
        true
    )
) {
    responder(false, "El contenido de la portada no es válido.", 400);
}

if (
    !in_array(
        $mimeLibro,
        $mimesLibro[$extensionLibro],
        true
    )
) {
    responder(
        false,
        "El contenido del libro no coincide con su formato.",
        400
    );
}

// Crear carpetas de almacenamiento
$carpetaPortadas = _DIR_ . "/uploads/portadas/";
$carpetaLibros = _DIR_ . "/uploads/libros/";

foreach ([$carpetaPortadas, $carpetaLibros] as $carpeta) {

    if (
        !is_dir($carpeta) &&
        !mkdir($carpeta, 0755, true) &&
        !is_dir($carpeta)
    ) {
        responder(
            false,
            "No se pudieron crear las carpetas de almacenamiento.",
            500
        );
    }
}

// Generar nombres únicos para evitar sobrescribir archivos
try {

    $nombrePortada = bin2hex(random_bytes(16)) . "." . $extensionPortada;
    $nombreLibro = bin2hex(random_bytes(16)) . "." . $extensionLibro;

} catch (Throwable $e) {

    responder(
        false,
        "No se pudieron generar los nombres de los archivos.",
        500
    );
}

// Rutas físicas
$rutaFisicaPortada = $carpetaPortadas . $nombrePortada;
$rutaFisicaLibro = $carpetaLibros . $nombreLibro;

// Rutas que se guardarán en MySQL
$rutaBDPortada = "uploads/portadas/" . $nombrePortada;
$rutaBDLibro = "uploads/libros/" . $nombreLibro;

// Guardar portada
if (!move_uploaded_file($portada["tmp_name"], $rutaFisicaPortada)) {
    responder(false, "No se pudo guardar la portada.", 500);
}

// Guardar libro
if (!move_uploaded_file($archivo["tmp_name"], $rutaFisicaLibro)) {

    if (file_exists($rutaFisicaPortada)) {
        unlink($rutaFisicaPortada);
    }

    responder(false, "No se pudo guardar el archivo del libro.", 500);
}

// Registrar información en MySQL
try {

    // Comprobar que la categoría exista
    $consultaCategoria = $pdo->prepare(
        "SELECT id_categoria
         FROM categorias
         WHERE id_categoria = :id_categoria
         LIMIT 1"
    );

    $consultaCategoria->execute([
        ":id_categoria" => $id_categoria
    ]);

    if (!$consultaCategoria->fetch()) {

        unlink($rutaFisicaPortada);
        unlink($rutaFisicaLibro);

        responder(false, "La categoría seleccionada no existe.", 400);
    }

    $pdo->beginTransaction();

    $consulta = "INSERT INTO libros (
                    titulo,
                    autor,
                    id_categoria,
                    descripcion,
                    portada_ruta,
                    archivo_ruta,
                    archivo_nombre,
                    formato,
                    estado
                ) VALUES (
                    :titulo,
                    :autor,
                    :id_categoria,
                    :descripcion,
                    :portada_ruta,
                    :archivo_ruta,
                    :archivo_nombre,
                    :formato,
                    'Publicado'
                )";

    $stmt = $pdo->prepare($consulta);

    $stmt->execute([
        ":titulo" => $titulo,
        ":autor" => $autor,
        ":id_categoria" => $id_categoria,
        ":descripcion" => $descripcion !== "" ? $descripcion : null,
        ":portada_ruta" => $rutaBDPortada,
        ":archivo_ruta" => $rutaBDLibro,
        ":archivo_nombre" => basename($archivo["name"]),
        ":formato" => strtoupper($extensionLibro)
    ]);

    $idLibro = $pdo->lastInsertId();

    $pdo->commit();

    responder(
        true,
        "El libro se publicó correctamente. ID: " . $idLibro
    );

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // Eliminar archivos si no se pudo registrar el libro
    if (file_exists($rutaFisicaPortada)) {
        unlink($rutaFisicaPortada);
    }

    if (file_exists($rutaFisicaLibro)) {
        unlink($rutaFisicaLibro);
    }

    error_log("Error al publicar libro: " . $e->getMessage());

    responder(
        false,
        "No se pudo registrar el libro en la base de datos. Verifica la categoría y las columnas de la tabla.",
        500
    );
}

?>