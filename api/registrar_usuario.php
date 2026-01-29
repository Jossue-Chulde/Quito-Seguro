<?php
require_once '../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$input = file_get_contents('php://input');
$data = json_decode($input, true);

$required = ['nombre', 'email', 'password'];
foreach ($required as $field) {
    if (!isset($data[$field]) || empty(trim($data[$field]))) {
        echo json_encode(['success' => false, 'message' => "El campo '$field' es requerido"]);
        exit();
    }
}

$nombre = trim($data['nombre']);
$email = trim($data['email']);
$telefono = isset($data['telefono']) ? trim($data['telefono']) : '';
$password = $data['password'];

// Validaciones básicas
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Email inválido']);
    exit();
}

if (strlen($password) < 6) {
    echo json_encode(['success' => false, 'message' => 'La contraseña debe tener al menos 6 caracteres']);
    exit();
}

// Simular registro exitoso
echo json_encode([
    'success' => true,
    'message' => 'Usuario registrado exitosamente',
    'user_id' => time(),
    'user' => [
        'id_usuario' => time(),
        'correo' => $email,
        'nombre_completo' => $nombre,
        'telefono' => $telefono,
        'fecha_registro' => date('Y-m-d H:i:s')
    ]
]);
?>