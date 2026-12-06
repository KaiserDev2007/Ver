<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

include_once 'conexion.php';

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id_usuario) && !empty($data->tipo_discapacidad)) {
    $id_usuario = $data->id_usuario;
    $tipo_discapacidad = $data->tipo_discapacidad; // Ej: 'Baja Visión', 'Ceguera Total'
    $usa_lector_pantalla = isset($data->usa_lector_pantalla) ? $data->usa_lector_pantalla : 1;[cite: 4]
    $preferencia_audio = isset($data->preferencia_audio) ? $data->preferencia_audio : 'Sintetizador';[cite: 4]
    $tamano_fuente_preferido = isset($data->tamano_fuente_preferido) ? $data->tamano_fuente_preferido : 'Grande';[cite: 4]
    $alto_contraste = isset($data->alto_contraste) ? $data->alto_contraste : 0;[cite: 4]
    $observaciones = isset($data->observaciones) ? $data->observaciones : null;[cite: 4]

    try {
        // Usamos una transaccion para asegurar la integridad en ambas tablas
        $pdo->beginTransaction();

        // 1. Insertar en la tabla de requerimientos de accesibilidad[cite: 4]
        $queryReq = "INSERT INTO requerimientos_accesibilidad (tipo_discapacidad, usa_lector_pantalla, preferencia_audio, tamano_fuente_preferido, alto_contraste, observaciones) 
                     VALUES (:tipo_discapacidad, :usa_lector_pantalla, :preferencia_audio, :tamano_fuente_preferido, :alto_contraste, :observaciones)";
        
        $stmtReq = $pdo->prepare($queryReq);
        $stmtReq->execute([
            ':tipo_discapacidad' => $tipo_discapacidad,
            ':usa_lector_pantalla' => $usa_lector_pantalla,
            ':preferencia_audio' => $preferencia_audio,
            ':tamano_fuente_preferido' => $tamano_fuente_preferido,
            ':alto_contraste' => $alto_contraste,
            ':observaciones' => $observaciones
        ]);
        
        $id_requerimiento = $pdo->lastInsertId();

        // 2. Asociar el requerimiento al perfil del estudiante[cite: 4]
        $queryPerfil = "INSERT INTO estudiantes_perfil (id_usuario, id_requerimiento) 
                        VALUES (:id_usuario, :id_requerimiento)
                        ON DUPLICATE KEY UPDATE id_requerimiento = :id_requerimiento";
        
        $stmtPerfil = $pdo->prepare($queryPerfil);
        $stmtPerfil->execute([
            ':id_usuario' => $id_usuario,
            ':id_requerimiento' => $id_requerimiento
        ]);

        $pdo->commit();
        echo json_encode(["success" => true, "message" => "Configuración de accesibilidad guardada con éxito."]);

    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["success" => false, "error" => "Error al guardar preferencias: " . $e->getMessage()]);
    }
} else {
    echo json_encode(["success" => false, "error" => "Faltan datos obligatorios para guardar la configuración."]);
}
?>