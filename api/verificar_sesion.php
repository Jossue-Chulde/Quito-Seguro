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

// Verificar sesión activa
$sql = "SELECT u.id_usuario, u.correo, u.nombre_completo, u.telefono, s.token_sesion
        FROM usuarios u
        INNER JOIN sesiones_usuario s ON u.id_usuario = s.id_usuario
        WHERE u.id_usuario = ? 
          AND s.token_sesion = ? 
          AND s.activa = 1 
          AND u.activo = 1
          AND s.fecha_inicio > DATE_SUB(NOW(), INTERVAL 24 HOUR)";
$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $id_usuario, $token);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    
    // Actualizar última actividad
    $update_sql = "UPDATE sesiones_usuario SET fecha_cierre = NULL WHERE token_sesion = ?";
    $update_stmt = $conn->prepare($update_sql);
    $update_stmt->bind_param("s", $token);
    $update_stmt->execute();
    $update_stmt->close();
    
    echo json_encode([
        'success' => true,
        'message' => 'Sesión válida',
        'user' => [
            'id_usuario' => $user['id_usuario'],
            'nombre' => $user['nombre_completo'],
            'correo' => $user['correo'],
            'telefono' => $user['telefono']
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Sesión expirada o inválida'
    ]);
}

$stmt->close();
$conn->close();
?>