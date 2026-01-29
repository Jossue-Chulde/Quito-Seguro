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
if (!isset($data['id_punto']) || !isset($data['latitud']) || !isset($data['longitud'])) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos para la alerta']);
    exit();
}

$id_punto = intval($data['id_punto']);
$id_usuario = isset($data['id_usuario']) ? intval($data['id_usuario']) : null;
$latitud = floatval($data['latitud']);
$longitud = floatval($data['longitud']);
$mensaje = isset($data['mensaje']) ? trim($data['mensaje']) : 'Alerta enviada desde Quito Seguro';

$conn = getDBConnection();

// Verificar que el punto seguro existe
$check_sql = "SELECT id_punto, nombre FROM puntos_seguros WHERE id_punto = ? AND activo = 1";
$check_stmt = $conn->prepare($check_sql);
$check_stmt->bind_param("i", $id_punto);
$check_stmt->execute();
$check_result = $check_stmt->get_result();

if ($check_result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Punto seguro no encontrado']);
    $check_stmt->close();
    $conn->close();
    exit();
}

$punto = $check_result->fetch_assoc();
$check_stmt->close();

// Verificar usuario si se proporcionó
if ($id_usuario) {
    $user_sql = "SELECT id_usuario FROM usuarios WHERE id_usuario = ? AND activo = 1";
    $user_stmt = $conn->prepare($user_sql);
    $user_stmt->bind_param("i", $id_usuario);
    $user_stmt->execute();
    $user_result = $user_stmt->get_result();
    
    if ($user_result->num_rows === 0) {
        $id_usuario = null; // Usuario no válido, tratar como anónimo
    }
    $user_stmt->close();
}

// Insertar alerta usando el procedimiento almacenado
$alert_sql = "CALL registrar_alerta(?, ?, ?, ?, ?)";
$alert_stmt = $conn->prepare($alert_sql);
$alert_stmt->bind_param("iidds", $id_usuario, $id_punto, $latitud, $longitud, $mensaje);

if ($alert_stmt->execute()) {
    $result = $alert_stmt->get_result();
    $row = $result->fetch_assoc();
    $id_alerta = $row['id_alerta_generada'];
    
    // Registrar log
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'Desconocido';
    $detalles = "Alerta #$id_alerta enviada al punto: {$punto['nombre']}";
    
    $log_sql = "INSERT INTO logs_actividad (id_usuario, accion, detalles, ip_address, user_agent) 
                VALUES (?, 'alerta', ?, ?, ?)";
    $log_stmt = $conn->prepare($log_sql);
    $log_stmt->bind_param("isss", $id_usuario, $detalles, $ip_address, $user_agent);
    $log_stmt->execute();
    $log_stmt->close();
    
    // Aquí podrías agregar lógica para notificaciones en tiempo real
    // Por ejemplo: WebSocket, email, SMS, etc.
    
    echo json_encode([
        'success' => true,
        'message' => 'Alerta registrada exitosamente',
        'id_alerta' => $id_alerta,
        'punto' => $punto['nombre']
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Error al registrar alerta: ' . $conn->error
    ]);
}

$alert_stmt->close();
$conn->close();
?>