<?php
require_once '../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

if (!isset($data['email']) || !isset($data['password'])) {
    echo json_encode(['success' => false, 'message' => 'Email y contraseña requeridos']);
    exit();
}

$email = trim($data['email']);
$password = $data['password'];

// Credenciales de prueba
if ($email === 'admin@quito-seguro.com' && $password === 'admin123') {
    echo json_encode([
        'success' => true,
        'message' => 'Login exitoso',
        'user' => [
            'id_usuario' => 1,
            'correo' => $email,
            'nombre_completo' => 'Administrador',
            'telefono' => '0991234567',
            'fecha_registro' => date('Y-m-d H:i:s')
        ]
    ]);
} else {
    // Para cualquier otro email, crear usuario temporal
    echo json_encode([
        'success' => true,
        'message' => 'Login exitoso (modo prueba)',
        'user' => [
            'id_usuario' => time(),
            'correo' => $email,
            'nombre_completo' => explode('@', $email)[0],
            'telefono' => '',
            'fecha_registro' => date('Y-m-d H:i:s')
        ]
    ]);
}
?>