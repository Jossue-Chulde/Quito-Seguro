<?php
// Configuración general de la aplicación
define('APP_NAME', 'Quito Seguro');
define('APP_VERSION', '1.0.0');
define('APP_ENV', 'development'); // development, testing, production

// Configuración de correo (para notificaciones futuras)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'tu_email@gmail.com');
define('SMTP_PASS', 'tu_password');
define('SMTP_FROM', 'notificaciones@quito-seguro.com');

// Configuración de JWT (para autenticación avanzada)
define('JWT_SECRET', 'tu_clave_secreta_jwt_aqui');
define('JWT_EXPIRE', 86400); // 24 horas en segundos

// Límites de la aplicación
define('MAX_ALERTAS_DIARIAS', 5);
define('MAX_RESENAS_POR_USUARIO', 10);

// Configuración del mapa
define('MAP_DEFAULT_LAT', -0.1807);
define('MAP_DEFAULT_LNG', -78.4678);
define('MAP_DEFAULT_ZOOM', 13);
define('MAP_MAX_ZOOM', 18);
define('MAP_MIN_ZOOM', 10);

// Manejo de errores
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Zona horaria
date_default_timezone_set('America/Guayaquil');

// Función para respuestas JSON estandarizadas
function jsonResponse($success, $message = '', $data = [], $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    
    $response = [
        'success' => $success,
        'message' => $message,
        'timestamp' => date('Y-m-d H:i:s'),
        'data' => $data
    ];
    
    echo json_encode($response);
    exit();
}

// Función para validar email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Función para sanitizar entrada
function sanitizeInput($input) {
    if (is_array($input)) {
        return array_map('sanitizeInput', $input);
    }
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Función para log de errores
function logError($message, $file = 'error.log') {
    $logMessage = date('Y-m-d H:i:s') . " - " . $message . PHP_EOL;
    file_put_contents(__DIR__ . '/../logs/' . $file, $logMessage, FILE_APPEND);
}
?>