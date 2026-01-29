<?php
require_once '../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

// Obtener datos del POST
$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['id_usuario']) || !isset($data['token'])) {
    echo json_encode(['success' => false, 'message' => 'Datos de sesión requeridos']);
    exit();
}

$id_usuario = intval($data['id_usuario']);
$token = trim($data['token']);

$conn = getDBConnection();

// Cerrar sesión
$update_sql = "UPDATE sesiones_usuario 
               SET activa = 0, fecha_cierre = NOW() 
               WHERE id_usuario = ? AND token_sesion = ? AND activa = 1";
$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param("is", $id_usuario, $token);
$update_stmt->execute();

if ($update_stmt->affected_rows > 0) {
    // Registrar log
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido';
    
    $log_sql = "INSERT INTO logs_actividad (id_usuario, accion, detalles, ip_address, user_agent) 
                VALUES (?, 'logout', 'Cierre de sesión exitoso', ?, ?)";
    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("iss", $id_usuario, $ip_address, $user_agent);
    $log_stmt->execute();
    $log_stmt->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Sesión cerrada exitosamente'
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'No se encontró una sesión activa'
    ]);
}

$update_stmt->close();
$conn->close();
?>