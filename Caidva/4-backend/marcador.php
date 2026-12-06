<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once 'conexion.php';

$method = $_SERVER['REQUEST_METHOD'];

// ==========================================
// GUARDAR O ACTUALIZAR MARCADOR (POST)
// ==========================================
if ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"));

    if (!empty($data->id_usuario) && !empty($data->id_recurso) && isset($data->numero_parrafo)) {
        $id_usuario = $data->id_usuario;
        $id_recurso = $data->id_recurso;
        $numero_parrafo = $data->numero_parrafo;

        try {
           
            $query = "INSERT INTO marcadores_lectura (id_usuario, id_recurso, numero_parrafo) 
                      VALUES (:id_usuario, :id_recurso, :numero_parrafo)
                      ON DUPLICATE KEY UPDATE numero_parrafo = :numero_parrafo, fecha_actualizacion = CURRENT_TIMESTAMP()";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':id_usuario' => $id_usuario,
                ':id_recurso' => $id_recurso,
                ':numero_parrafo' => $numero_parrafo
            ]);

            echo json_encode(["success" => true, "message" => "Progreso de lectura guardado con éxito."]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "error" => "Error al guardar el marcador: " . $e->getMessage()]);
        }
    } else {
        echo json_encode(["success" => false, "error" => "Faltan datos requeridos (usuario, recurso o párrafo)."]);
    }
}

// ==========================================
// CONSULTAR MARCADOR (GET)
// ==========================================
if ($method === 'GET') {
    if (isset($_GET['id_usuario']) && isset($_GET['id_recurso'])) {
        $id_usuario = $_GET['id_usuario'];
        $id_recurso = $_GET['id_recurso'];

        try {
            $query = "SELECT numero_parrafo, fecha_actualizacion FROM marcadores_lectura 
                      WHERE id_usuario = :id_usuario AND id_recurso = :id_recurso";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':id_usuario' => $id_usuario,
                ':id_recurso' => $id_recurso
            ]);

            if ($stmt->rowCount() > 0) {
                $marcador = $stmt->fetch(PDO::FETCH_ASSOC);
                echo json_encode(["success" => true, "marcador" => $marcador]);
            } else {
                // Si aún no ha leído este libro, empieza en el párrafo 1
                echo json_encode(["success" => true, "marcador" => ["numero_parrafo" => 1]]);
            }
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "error" => "Error al consultar el marcador: " . $e->getMessage()]);
        }
    } else {
        echo json_encode(["success" => false, "error" => "Faltan parámetros en la URL (id_usuario o id_recurso)."]);
    }
}
?>