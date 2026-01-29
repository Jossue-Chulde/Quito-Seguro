<?php
require_once '../db_config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

if (!isset($_GET['id_punto'])) {
    echo json_encode(['success' => false, 'message' => 'ID de punto requerido']);
    exit();
}

$id_punto = intval($_GET['id_punto']);
$lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

$conn = getDBConnection();

// Obtener información detallada del punto
$sql = "SELECT p.*, t.nombre_tipo, t.icono, t.descripcion as tipo_descripcion
        FROM puntos_seguros p
        JOIN tipos_punto_seguro t ON p.id_tipo = t.id_tipo
        WHERE p.id_punto = ? AND p.activo = 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_punto);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Punto seguro no encontrado']);
    $stmt->close();
    $conn->close();
    exit();
}

$punto = $result->fetch_assoc();
$stmt->close();

// Calcular distancia si se proporcionaron coordenadas
if ($lat !== null && $lng !== null) {
    $distance_sql = "SELECT (6371 * ACOS(
                        COS(RADIANS(?)) * COS(RADIANS(p.latitud)) * 
                        COS(RADIANS(p.longitud) - RADIANS(?)) + 
                        SIN(RADIANS(?)) * SIN(RADIANS(p.latitud))
                    )) as distancia_km
                    FROM puntos_seguros p
                    WHERE p.id_punto = ?";
    $distance_stmt = $conn->prepare($distance_sql);
    $distance_stmt->bind_param("dddi", $lat, $lng, $lat, $id_punto);
    $distance_stmt->execute();
    $distance_result = $distance_stmt->get_result();
    
    if ($distance_row = $distance_result->fetch_assoc()) {
        $punto['distancia_km'] = round($distance_row['distancia_km'], 2);
    }
    $distance_stmt->close();
}

// Obtener reseñas
$reseñas_sql = "SELECT r.*, u.nombre_completo as nombre_usuario 
                FROM reseñas r 
                JOIN usuarios u ON r.id_usuario = u.id_usuario 
                WHERE r.id_punto = ? 
                ORDER BY r.fecha_creacion DESC 
                LIMIT 10";
$reseñas_stmt = $conn->prepare($reseñas_sql);
$reseñas_stmt->bind_param("i", $id_punto);
$reseñas_stmt->execute();
$reseñas_result = $reseñas_stmt->get_result();

$punto['reseñas'] = [];
$total_calificaciones = 0;
$suma_calificaciones = 0;

while ($reseña = $reseñas_result->fetch_assoc()) {
    $punto['reseñas'][] = $reseña;
    $total_calificaciones++;
    $suma_calificaciones += $reseña['calificacion'];
}

$reseñas_stmt->close();

// Calcular promedio
$punto['total_reseñas'] = $total_calificaciones;
$punto['calificacion_promedio'] = $total_calificaciones > 0 
    ? round($suma_calificaciones / $total_calificaciones, 1) 
    : 0;

// Obtener estadísticas de alertas
$alertas_sql = "SELECT 
                COUNT(*) as total_alertas,
                SUM(CASE WHEN estado = 'atendida' THEN 1 ELSE 0 END) as alertas_atendidas,
                MAX(fecha_alerta) as ultima_alerta
                FROM alertas 
                WHERE id_punto = ?";
$alertas_stmt = $conn->prepare($alertas_sql);
$alertas_stmt->bind_param("i", $id_punto);
$alertas_stmt->execute();
$alertas_result = $alertas_stmt->get_result();

if ($alertas_row = $alertas_result->fetch_assoc()) {
    $punto['estadisticas_alertas'] = $alertas_row;
}
$alertas_stmt->close();

// Agregar clase CSS
switch($punto['id_tipo']) {
    case 1: $punto['tipo_class'] = 'policia'; break;
    case 2: $punto['tipo_class'] = 'hospital'; break;
    case 3: $punto['tipo_class'] = 'bomberos'; break;
    case 4: $punto['tipo_class'] = 'atencion'; break;
    default: $punto['tipo_class'] = 'referencia';
}

$conn->close();

echo json_encode([
    'success' => true,
    'punto' => $punto
]);
?>