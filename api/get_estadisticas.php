<?php
require_once '../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$conn = getDBConnection();

// Obtener estadísticas generales
$estadisticas = [];

// Total de puntos por tipo
$tipos_sql = "SELECT t.nombre_tipo, COUNT(p.id_punto) as cantidad
              FROM tipos_punto_seguro t
              LEFT JOIN puntos_seguros p ON t.id_tipo = p.id_tipo AND p.activo = 1
              GROUP BY t.id_tipo";
$tipos_result = $conn->query($tipos_sql);
$estadisticas['puntos_por_tipo'] = [];
while ($row = $tipos_result->fetch_assoc()) {
    $estadisticas['puntos_por_tipo'][] = $row;
}

// Total de usuarios registrados
$usuarios_sql = "SELECT COUNT(*) as total FROM usuarios WHERE activo = 1";
$usuarios_result = $conn->query($usuarios_sql);
$estadisticas['total_usuarios'] = $usuarios_result->fetch_assoc()['total'];

// Total de alertas
$alertas_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) as pendientes,
                SUM(CASE WHEN estado = 'atendida' THEN 1 ELSE 0 END) as atendidas,
                DATE(fecha_alerta) as fecha,
                COUNT(*) as cantidad
                FROM alertas 
                WHERE fecha_alerta >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                GROUP BY DATE(fecha_alerta)
                ORDER BY fecha DESC";
$alertas_result = $conn->query($alertas_sql);
$estadisticas['alertas_recientes'] = [];
while ($row = $alertas_result->fetch_assoc()) {
    $estadisticas['alertas_recientes'][] = $row;
}

// Puntos más activos (con más alertas)
$activos_sql = "SELECT p.nombre, t.nombre_tipo, COUNT(a.id_alerta) as total_alertas
                FROM puntos_seguros p
                JOIN tipos_punto_seguro t ON p.id_tipo = t.id_tipo
                LEFT JOIN alertas a ON p.id_punto = a.id_punto
                WHERE p.activo = 1
                GROUP BY p.id_punto
                ORDER BY total_alertas DESC
                LIMIT 10";
$activos_result = $conn->query($activos_sql);
$estadisticas['puntos_mas_activos'] = [];
while ($row = $activos_result->fetch_assoc()) {
    $estadisticas['puntos_mas_activos'][] = $row;
}

// Reseñas recientes
$reseñas_sql = "SELECT r.comentario, r.calificacion, u.nombre_completo, p.nombre as punto_nombre, r.fecha_creacion
                FROM reseñas r
                JOIN usuarios u ON r.id_usuario = u.id_usuario
                JOIN puntos_seguros p ON r.id_punto = p.id_punto
                WHERE r.fecha_creacion >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                ORDER BY r.fecha_creacion DESC
                LIMIT 10";
$reseñas_result = $conn->query($reseñas_sql);
$estadisticas['reseñas_recientes'] = [];
while ($row = $reseñas_result->fetch_assoc()) {
    $estadisticas['reseñas_recientes'][] = $row;
}

$conn->close();

echo json_encode([
    'success' => true,
    'estadisticas' => $estadisticas,
    'timestamp' => date('Y-m-d H:i:s')
]);
?>