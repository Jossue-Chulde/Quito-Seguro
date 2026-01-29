<?php
require_once '../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Obtener datos del POST
$data = json_decode(file_get_contents('php://input'), true);

// Validar campos requeridos
$required_fields = ['id_punto', 'id_usuario', 'calificacion'];
foreach ($required_fields as $field) {
    if (!isset($data[$field])) {
        echo json_encode(['success' => false, 'message' => "El campo $field es requerido"]);
        exit();
    }
}

$id_punto = intval($data['id_punto']);
$id_usuario = intval($data['id_usuario']);
$calificacion = intval($data['calificacion']);
$comentario = isset($data['comentario']) ? trim($data['comentario']) : null;

// Validar calificación
if ($calificacion < 1 || $calificacion > 5) {
    echo json_encode(['success' => false, 'message' => 'La calificación debe estar entre 1 y 5']);
    exit();
}

$conn = getDBConnection();

// Verificar que el punto seguro existe
$check_punto_sql = "SELECT id_punto FROM puntos_seguros WHERE id_punto = ? AND activo = 1";
$check_punto_stmt = $conn->prepare($check_punto_sql);
$check_punto_stmt->bind_param("i", $id_punto);
$check_punto_stmt->execute();
$check_punto_result = $check_punto_stmt->get_result();

if ($check_punto_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Punto seguro no encontrado']);
    $check_punto_stmt->close();
    $conn->close();
    exit();
}
$check_punto_stmt->close();

// Verificar que el usuario existe y está activo
$check_user_sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND activo = 1";
$check_user_stmt = $conn->prepare($check_user_sql);
$check_user_stmt->bind_param("i", $id_usuario);
$check_user_stmt->execute();
$check_user_result = $check_user_stmt->get_result();

if ($check_user_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Usuario no válido']);
    $check_user_stmt->close();
    $conn->close();
    exit();
}
$check_user_stmt->close();

// Verificar si el usuario ya dejó una reseña para este punto
$check_resena_sql = "SELECT id_reseña FROM reseñas WHERE id_punto = ? AND id_usuario = ?";
$check_resena_stmt = $conn->prepare($check_resena_sql);
$check_resena_stmt->bind_param("ii", $id_punto, $id_usuario);
$check_resena_stmt->execute();
$check_resena_result = $check_resena_stmt->get_result();

if ($check_resena_result->num_rows > 0) {
    // Actualizar reseña existente
    $update_sql = "UPDATE reseñas 
                   SET calificacion = ?, comentario = ?, fecha_actualizacion = NOW() 
                   WHERE id_punto = ? AND id_usuario = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("isii", $calificacion, $comentario, $id_punto, $id_usuario);
    
    if ($update_stmt->execute()) {
        echo json_encode([
            'success' => true,
            'message' => 'Reseña actualizada exitosamente',
            'action' => 'updated'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error al actualizar reseña: ' . $conn->error
        ]);
    }
    
    $update_stmt->close();
} else {
    // Insertar nueva reseña
    $insert_sql = "INSERT INTO reseñas (id_usuario, id_punto, calificacion, comentario) 
                   VALUES (?, ?, ?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("iiis", $id_usuario, $id_punto, $calificacion, $comentario);
    
    if ($insert_stmt->execute()) {
        $id_resena = $insert_stmt->insert_id;
        
        // Registrar log
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido';
        $detalles = "Reseña #$id_resena agregada al punto #$id_punto";
        
        $log_sql = "INSERT INTO logs_actividad (id_usuario, accion, detalles, ip_address, user_agent) 
                    VALUES (?, 'reseña', ?, ?, ?)";
        $log_stmt = $conn->prepare($log_sql);
        $log_stmt->bind_param("isss", $id_usuario, $detalles, $ip_address, $user_agent);
        $log_stmt->execute();
        $log_stmt->close();
        
        echo json_encode([
            'success' => true,
            'message' => 'Reseña registrada exitosamente',
            'id_resena' => $id_resena,
            'action' => 'created'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Error al registrar reseña: ' . $conn->error
        ]);
    }
    
    $insert_stmt->close();
}

$check_resena_stmt->close();
$conn->close();
?>